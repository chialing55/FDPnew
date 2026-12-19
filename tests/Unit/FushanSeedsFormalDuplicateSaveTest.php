<?php

namespace Tests\Unit;

use App\Http\Controllers\Fushan\SeedsSaveController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedsFormalDuplicateSaveTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql2');
        config(['database.connections.mysql2' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql2');
        $db = $this->db();
        $db->getPdo()->sqliteCreateFunction('CONCAT', fn (...$values) => implode('', $values));
        $db->getSchemaBuilder()->create('fulldata', function ($table) {
            $table->increments('id');
            $table->integer('census');
            foreach (['trap', 'csp', 'sp', 'identified', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'identifier', 'note', 'checknote', 'row_uuid', 'updated_id', 'updated_at'] as $field) {
                $table->string($field)->nullable();
            }
        });
        $db->getSchemaBuilder()->create('fixlog', function ($table) {
            foreach (['id', 'type', 'census', 'descript', 'updated_id', 'updated_at'] as $field) {
                $table->string($field)->nullable();
            }
        });
        $this->actingAs((new User)->forceFill(['is_admin' => 1, 'account' => 'test']));
    }

    protected function tearDown(): void
    {
        DB::purge('mysql2');
        config(['database.connections.mysql2' => $this->originalConnection]);
        parent::tearDown();
    }

    private function db()
    {
        return DB::connection('mysql2');
    }

    private function row(array $overrides = []): array
    {
        return array_replace(['id' => '', 'census' => 1190, 'trap' => '076', 'csp' => '烏心石', 'code' => '5',
            'count' => '354', 'seeds' => '0', 'viability' => '0', 'fragments' => '0', 'sex' => '',
            'identifier' => '黃小俊', 'note' => '', 'checknote' => ''], $overrides);
    }

    private function stored(int $id, array $overrides = []): array
    {
        $row = $this->row(array_replace(['id' => $id, 'sp' => 'MICHCO', 'identified' => 'Y'], $overrides));
        $this->db()->table('fulldata')->insert($row);

        return $row;
    }

    private function save(array $rows, string $method = 'savedata1', bool $unknown = false): array
    {
        $controller = new class extends SeedsSaveController {
            public function spinfo()
            {
                return ['烏心石' => ['size' => 'B', 'sp' => 'MICHCO', 'identified' => 'Y']];
            }

            public function getUnknownRedata(string $unk): array
            {
                return [];
            }

            protected function prepareInsertRow(array $row, array $spinfo, array $existingSigns, string $type, string $updatedBy, ?string $fallbackCensus = null): array
            {
                $values = parent::prepareInsertRow($row, $spinfo, $existingSigns, $type, $updatedBy, $fallbackCensus);
                // SQLite treats id=0 literally; MySQL uses it as auto increment.
                unset($values['id']);

                return $values;
            }
        };
        $request = Request::create('/', 'POST', ['data' => $rows, 'currentCensus' => 1190]);
        $request->setUserResolver(fn () => auth()->user());

        if ($unknown) {
            $method = $method === 'savedata1' ? 'saveNewUnknownData' : 'saveUnknownData';

            return $controller->$method($request, 'UNKUNK', 'fulldata');
        }

        return $controller->$method($request, 'fulldata');
    }

    private function assertRejected(array $result, array $errorKeys): void
    {
        $this->assertFalse($result['ok']);
        $this->assertSame('error', $result['status']);
        $this->assertSame($errorKeys, array_keys($result['errors']));
    }

    public function test_species_outside_the_list_are_saved_unlinked_and_reported(): void
    {
        $result = $this->save([$this->row(['csp' => '樹絨蘭']), $this->row(['trap' => '077'])]);

        $this->assertTrue($result['ok']);
        $this->assertSame(['樹絨蘭'], $result['unlisted_species']);
        $stored = $this->db()->table('fulldata')->where('csp', '樹絨蘭')->first();
        $this->assertSame('', $stored->sp);
        $this->assertSame('N', $stored->identified);
    }

    public function test_two_new_rows_with_the_same_key_in_one_save_are_rejected(): void
    {
        $result = $this->save([$this->row(), $this->row(['count' => '234'])]);
        $this->assertRejected($result, ['data.0.csp', 'data.1.csp']);
        $this->assertSame(0, $this->db()->table('fulldata')->count());
        $this->assertSame(0, $this->db()->table('fixlog')->count());
    }

    public function test_new_row_duplicating_a_stored_row_is_rejected(): void
    {
        $this->stored(1);
        $this->assertRejected($this->save([$this->row(['trap' => 76, 'count' => '234'])]), ['data.0.csp']);
        $this->assertSame(1, $this->db()->table('fulldata')->count());
    }

    public function test_one_duplicate_rejects_the_whole_batch_and_keeps_nothing_rows(): void
    {
        $this->stored(1);
        $this->stored(2, ['trap' => '077', 'csp' => 'nothing', 'code' => '0', 'count' => '0']);
        $result = $this->save([$this->row(['trap' => '077']), $this->row(['count' => '234'])]);
        $this->assertRejected($result, ['data.1.csp']);
        $this->assertSame(['烏心石', 'nothing'], $this->db()->table('fulldata')->orderBy('id')->pluck('csp')->all());
    }

    public function test_editing_a_row_into_a_duplicate_is_rejected(): void
    {
        $this->stored(1);
        $row = $this->stored(2, ['code' => '6', 'count' => '1']);
        $this->assertRejected($this->save([array_replace($row, ['code' => '5'])], 'savedata'), ['data.0.csp']);
        $this->assertSame('6', $this->db()->table('fulldata')->find(2)->code);
    }

    public function test_new_row_in_the_existing_rows_table_is_checked_against_edits_in_the_same_save(): void
    {
        $row = $this->stored(1, ['code' => '6', 'count' => '1']);
        $result = $this->save([array_replace($row, ['code' => '5']), $this->row()], 'savedata');
        $this->assertRejected($result, ['data.0.csp', 'data.1.csp']);
        $this->assertSame(1, $this->db()->table('fulldata')->count());
    }

    public function test_distinct_rows_are_saved(): void
    {
        $result = $this->save([$this->row(), $this->row(['trap' => '077'])]);
        $this->assertTrue($result['ok']);
        $this->assertSame(2, $this->db()->table('fulldata')->count());
    }

    public function test_historical_duplicate_can_be_edited_without_changing_its_key(): void
    {
        $this->stored(1);
        $row = $this->stored(2, ['count' => '234']);
        $result = $this->save([array_replace($row, ['count' => '588'])], 'savedata');
        $this->assertTrue($result['ok']);
        $this->assertSame('588', $this->db()->table('fulldata')->find(2)->count);
    }

    public function test_historical_duplicate_can_be_moved_to_a_free_key(): void
    {
        $this->stored(1);
        $row = $this->stored(2, ['count' => '234']);
        $result = $this->save([array_replace($row, ['trap' => '077'])], 'savedata');
        $this->assertTrue($result['ok']);
        $this->assertSame('077', $this->db()->table('fulldata')->find(2)->trap);
    }

    public function test_same_key_in_another_census_is_allowed(): void
    {
        $this->stored(1);
        $result = $this->save([$this->row(['census' => 1191])]);
        $this->assertTrue($result['ok']);
    }

    public function test_unknown_new_rows_are_checked(): void
    {
        $result = $this->save([$this->row(['csp' => 'UNKUNK']), $this->row(['csp' => 'UNKUNK'])], 'savedata1', true);
        $this->assertRejected($result, ['data.0.csp', 'data.1.csp']);
        $this->assertSame(0, $this->db()->table('fulldata')->count());
    }

    public function test_unknown_edit_into_a_duplicate_is_rejected(): void
    {
        $this->stored(1, ['csp' => 'UNKUNK']);
        $row = $this->stored(2, ['csp' => 'UNKUNK', 'code' => '6', 'count' => '1']);
        $result = $this->save([array_replace($row, ['code' => '5'])], 'savedata', true);
        $this->assertRejected($result, ['data.0.csp']);
        $this->assertSame('6', $this->db()->table('fulldata')->find(2)->code);
    }
}
