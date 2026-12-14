<?php

namespace Tests\Unit;

use App\Http\Controllers\Fushan\SeedlingSaveController;
use App\Http\Controllers\Fushan\SeedlingController;
use App\Models\User;
use App\Services\Fushan\SeedlingEntryValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingRecruitTransitionTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        $db = DB::connection('mysql3');
        foreach (['slrecord', 'record1', 'record2', 'seedling_records', 'seedling_stems'] as $name) {
            $db->getSchemaBuilder()->create($name, function ($table) {
                $table->increments('id');
                foreach (['tag', 'mtag', 'census', 'year', 'month', 'date', 'trap', 'plot', 'csp', 'sprout', 'ht', 'cotno', 'leafno',
                    'status', 'recruit', 'note', 'alternote', 'updated_id', 'updated_at', 'source_id'] as $field) $table->string($field)->nullable();
            });
        }
        $row = ['tag' => 'A', 'mtag' => 'A', 'census' => 60, 'year' => 2026, 'month' => 2, 'date' => '2026-02-03',
            'trap' => 1, 'plot' => 1, 'csp' => '測試', 'sprout' => 'FALSE', 'ht' => 10, 'cotno' => 0, 'leafno' => 3,
            'status' => 'A', 'recruit' => 'O', 'note' => '', 'alternote' => ''];
        $id = $db->table('seedling_records')->insertGetId(array_replace($row, ['census' => 59]));
        foreach (['slrecord', 'record1', 'record2'] as $name) $db->table($name)->insert($row + ['source_id' => $id]);
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    private function save(string $entry, array $values): array
    {
        $row = (array) DB::connection('mysql3')->table('record'.$entry)->first();
        $request = Request::create('/', 'POST', ['entry' => $entry, 'data' => [array_replace($row, $values)]]);
        app()->instance('request', $request);
        return app(SeedlingSaveController::class)->savedata($request);
    }

    public function test_both_entries_convert_each_stem_independently_and_can_revert_to_baseline_o(): void
    {
        $db = DB::connection('mysql3');
        foreach (['1', '2'] as $entry) {
            $result = $this->save($entry, ['ht' => -2, 'cotno' => -2, 'leafno' => -2]);
            $this->assertSame('success', $result['datasavenote_type']);
            $this->assertStringContainsString('已將新舊類型改為 S', $result['datasavenote']);
            $this->assertSame('S', $db->table('record'.$entry)->value('recruit'));
            $this->assertSame('A', $db->table('record'.$entry)->value('status'));
            $this->save($entry, ['ht' => 10, 'cotno' => 0, 'leafno' => 3]);
            $this->assertSame('O', $db->table('record'.$entry)->value('recruit'));
        }
        $this->assertSame('O', $db->table('slrecord')->value('recruit'));
        $this->assertSame(1, $db->table('seedling_records')->count());
    }

    public function test_branch_also_converts_without_changing_its_main(): void
    {
        $db = DB::connection('mysql3');
        $row = (array) $db->table('record1')->first();
        unset($row['id']);
        $db->table('record1')->insert(array_replace($row, ['tag' => 'A.1', 'sprout' => 'TRUE']));
        $branch = (array) $db->table('record1')->where('tag', 'A.1')->first();
        $request = Request::create('/', 'POST', ['entry' => '1', 'data' => [array_replace($branch, ['ht' => -2, 'cotno' => -2, 'leafno' => -2])]]);
        app()->instance('request', $request);
        $result = app(SeedlingSaveController::class)->savedata($request);
        $this->assertSame('success', $result['datasavenote_type']);
        $this->assertSame('S', $db->table('record1')->where('tag', 'A.1')->value('recruit'));
        $this->assertSame('O', $db->table('record1')->where('tag', 'A')->value('recruit'));
        $this->assertSame('O', $db->table('record2')->value('recruit'));
    }

    public function test_existing_t_and_s_are_preserved_and_invalid_measurements_are_not_saved(): void
    {
        $validator = app(SeedlingEntryValidator::class);
        $row = (array) DB::connection('mysql3')->table('record1')->first();
        foreach (['T', 'S'] as $recruit) {
            DB::connection('mysql3')->table('seedling_records')->update(['recruit' => $recruit]);
            $this->assertSame($recruit, $validator->normalizeRecruit($row, [...$row, 'recruit' => $recruit])['recruit']);
        }
        $result = $this->save('1', ['ht' => -2, 'cotno' => -2, 'leafno' => 3]);
        $this->assertSame('error', $result['datasavenote_type']);
        $this->assertSame('O', DB::connection('mysql3')->table('record1')->value('recruit'));
    }

    public function test_hidden_source_id_cannot_be_changed_by_saved_input(): void
    {
        $source = DB::connection('mysql3')->table('record1')->value('source_id');
        $result = $this->save('1', ['source_id' => 999, 'note' => '一般備註']);
        $this->assertSame('success', $result['datasavenote_type']);
        $this->assertEquals($source, DB::connection('mysql3')->table('record1')->value('source_id'));
    }

    public function test_note_detection_ignores_spaces_case_and_fullwidth_but_warns_without_changing_values(): void
    {
        $validator = app(SeedlingEntryValidator::class);
        foreach (['DBH>1', 'dbh > 1 cm', 'ＤＢＨ　＞　１', '胸徑超過1公分', '胸徑 超過 1 公分', 'DBH>1.0cm'] as $note) {
            $this->assertNotEmpty($validator->dbhWarnings(['note' => $note]));
        }
        foreach (['DBH尚未超過1', '胸徑未超過1公分', '尚未DBH>1', 'DBH>10', 'DBH>1.5', '一般備註'] as $note) {
            $this->assertSame([], $validator->dbhWarnings(['note' => $note]));
        }
        $result = $this->save('1', ['note' => 'DBH>1']);
        $this->assertSame('success', $result['datasavenote_type']);
        $this->assertNotEmpty($result['warnings']);
        $this->assertEquals(10, DB::connection('mysql3')->table('record1')->value('ht'));
        $this->assertSame('O', DB::connection('mysql3')->table('record1')->value('recruit'));
        $this->assertSame([], $validator->dbhWarnings(['note' => 'DBH>1', 'ht' => -2, 'cotno' => -2, 'leafno' => -2]));
    }

    public function test_entry_controller_handles_empty_and_missing_work_tables_without_baseline_access(): void
    {
        $db = DB::connection('mysql3');
        $db->getSchemaBuilder()->drop('slrecord');
        $db->table('record1')->delete();
        $request = Request::create('/');
        $request->setUserResolver(fn () => new User(['account' => 'tester']));
        $route = (new \Illuminate\Routing\Route('GET', '/', []))->defaults('entry', '1');
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);
        $this->assertNull(app(SeedlingController::class)->entry($request)->getData()['census']);
        $db->getSchemaBuilder()->drop('record1');
        $this->assertNull(app(SeedlingController::class)->entry($request)->getData()['census']);
    }
}
