<?php

namespace Tests\Unit;

use App\Http\Controllers\Fushan\SeedsSaveController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FushanSeedsDuplicateSaveTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql2');
        config(['database.connections.mysql2' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql2');
        $db = DB::connection('mysql2');
        $db->getPdo()->sqliteCreateFunction('CONCAT', fn (...$values) => implode('', $values));
        $db->getSchemaBuilder()->create('record1', function ($table) {
            $table->increments('id');
            $table->integer('census');
            foreach (['trap', 'csp', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'identifier', 'note', 'checknote', 'row_uuid', 'updated_id', 'updated_at'] as $field) {
                $table->string($field)->nullable();
            }
            $table->boolean('admin_modified')->default(false);
            $table->boolean('admin_deleted')->default(false);
            $table->unique(['census', 'trap', 'csp', 'code'], 'seed_record_census_trap_csp_code_unique');
        });
        $this->migration()->up();
        $db->getSchemaBuilder()->create('dateinfo', function ($table) {
            $table->integer('census')->primary();
            $table->string('status');
        });
        $db->table('dateinfo')->insert(['census' => 1246, 'status' => 'in_progress']);
        $this->actingAs(new User(['is_admin' => false, 'account' => 'test']));
    }

    protected function tearDown(): void
    {
        DB::purge('mysql2');
        config(['database.connections.mysql2' => $this->originalConnection]);
        parent::tearDown();
    }

    private function row(array $overrides = []): array
    {
        return array_replace(['id' => '', 'census' => 1246, 'trap' => '104', 'csp' => '香楠', 'code' => '1',
            'count' => 1, 'seeds' => '1', 'viability' => '0', 'fragments' => '0', 'sex' => '',
            'identifier' => '黃小俊', 'note' => '', 'checknote' => ''], $overrides);
    }

    private function save(array $rows, bool $insertOnly = true): array
    {
        $controller = new class extends SeedsSaveController {
            public function spinfo() { return ['香楠' => ['size' => 'B']]; }

            protected function prepareInsertRow(array $row, array $spinfo, array $existingSigns, string $type, string $updatedBy, ?string $fallbackCensus = null): array
            {
                $values = parent::prepareInsertRow($row, $spinfo, $existingSigns, $type, $updatedBy, $fallbackCensus);
                // SQLite treats id=0 literally; MySQL's existing zero-id insert means auto increment.
                unset($values['id']);
                return $values;
            }
        };
        $request = Request::create('/', 'POST', ['data' => $rows, 'currentCensus' => 1246]);
        $request->setUserResolver(fn () => auth()->user());
        return $insertOnly ? $controller->savedata1($request, 'record') : $controller->savedata($request, 'record');
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_15_000001_allow_fs_seed_record_duplicates_for_validation.php');
    }

    public function test_same_batch_duplicates_are_saved_and_every_duplicate_has_a_checknote(): void
    {
        $result = $this->save([$this->row(['count' => 4, 'seeds' => 4]), $this->row(['csp' => '方榕', 'code' => 6, 'seeds' => 0]), $this->row()]);
        $this->assertTrue($result['ok']);
        $this->assertSame('partial', $result['status']);
        $this->assertCount(3, $result['inserted_ids']);
        $this->assertSame('重複。', $result['data'][0]['checknote']);
        $this->assertSame('', $result['data'][1]['checknote']);
        $this->assertSame('重複。', $result['data'][2]['checknote']);
        $this->assertSame(['checknote', 'checknote'], array_column($result['errors'], 'field'));
        $this->assertSame('4', $result['data'][0]['count']);
        $this->assertSame('1', $result['data'][2]['count']);
        $this->assertSame(3, DB::connection('mysql2')->table('record1')->count());
        $validation = app(\App\Services\Fushan\SeedsReviewService::class)->validateCensus(1246, ['香楠' => ['size' => 'B']]);
        $this->assertFalse($validation['valid']);
    }

    public function test_existing_duplicate_is_preserved_and_new_rows_are_saved_without_overwriting(): void
    {
        $db = DB::connection('mysql2');
        $db->table('record1')->insert($this->row(['id' => 1190, 'count' => 4, 'seeds' => 4, 'viability' => 1]));
        $result = $this->save([$this->row(['csp' => '方榕', 'code' => 6, 'seeds' => 0]), $this->row()]);
        $this->assertTrue($result['ok']);
        $this->assertSame('partial', $result['status']);
        $this->assertSame(3, $db->table('record1')->count());
        $this->assertSame('4', $db->table('record1')->find(1190)->count);
        $this->assertSame('重複。', $db->table('record1')->find(1190)->checknote);
    }

    public function test_existing_row_can_be_updated_and_a_new_distinct_row_added(): void
    {
        DB::connection('mysql2')->table('record1')->insert($this->row(['id' => 1190]));
        $result = $this->save([$this->row(['id' => 1190, 'note' => 'corrected']), $this->row(['csp' => '方榕', 'code' => 6, 'seeds' => 0])], false);
        $this->assertTrue($result['ok']);
        $this->assertSame('success', $result['status']);
        $this->assertSame(2, DB::connection('mysql2')->table('record1')->count());
        $this->assertSame('corrected', DB::connection('mysql2')->table('record1')->find(1190)->note);
    }

    public function test_duplicate_created_by_editing_is_saved_and_clears_after_correction(): void
    {
        $db = DB::connection('mysql2');
        $db->table('record1')->insert([$this->row(['id' => 1190]), $this->row(['id' => 1191, 'code' => 3, 'seeds' => 0])]);
        $result = $this->save([$this->row(['id' => 1190, 'code' => 3, 'seeds' => 0])], false);
        $this->assertTrue($result['ok']);
        $this->assertSame('重複。', $db->table('record1')->find(1190)->checknote);
        $this->assertSame('重複。', $db->table('record1')->find(1191)->checknote);
        $fixed = $this->save([$this->row(['id' => 1190])], false);
        $this->assertSame('success', $fixed['status']);
        $this->assertSame('', $db->table('record1')->find(1190)->checknote);
        $this->assertSame('', $db->table('record1')->find(1191)->checknote);
    }

    public function test_admin_deleted_rows_do_not_make_active_rows_duplicate(): void
    {
        $db = DB::connection('mysql2');
        $db->table('record1')->insert($this->row(['id' => 1190, 'trap' => '004', 'admin_deleted' => true]));
        $result = $this->save([$this->row(['trap' => 4])]);
        $this->assertTrue($result['ok']);
        $this->assertSame('success', $result['status']);
        $this->assertSame(2, $db->table('record1')->count());
        $this->assertSame(1, $db->table('record1')->find(1190)->admin_deleted);
    }

    public function test_other_validation_messages_remain_saved_as_checknotes(): void
    {
        $result = $this->save([$this->row(['seeds' => 0])]);
        $this->assertTrue($result['ok']);
        $this->assertSame('partial', $result['status']);
        $this->assertStringContainsString('種子數', $result['data'][0]['checknote']);
    }

    public function test_deleting_a_duplicate_rechecks_the_remaining_record(): void
    {
        $db = DB::connection('mysql2');
        $db->table('record1')->insert([$this->row(['id' => 1190, 'checknote' => '重複。']), $this->row(['id' => 1191, 'checknote' => '重複。'])]);
        $controller = new class extends SeedsSaveController {
            public function spinfo() { return ['香楠' => ['size' => 'B']]; }
        };
        $request = Request::create('/', 'DELETE');
        $request->setUserResolver(fn () => auth()->user());
        $result = $controller->deletedata($request, 1191, 'test', 1, 'record');
        $this->assertTrue($result['ok']);
        $this->assertSame(1, $db->table('record1')->count());
        $this->assertSame('', $result['data'][0]['checknote']);
        $this->assertSame('', $db->table('record1')->find(1190)->checknote);
    }

    public function test_locked_census_still_rejects_input_changes(): void
    {
        $db = DB::connection('mysql2');
        $db->table('dateinfo')->where('census', 1246)->update(['status' => 'pending_review']);
        try {
            $this->save([$this->row()]);
            $this->fail('A non-admin cannot edit a pending census.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
        $this->assertSame(0, $db->table('record1')->count());
    }

    public function test_migration_is_idempotent_and_refuses_destructive_rollback(): void
    {
        $db = DB::connection('mysql2');
        $this->migration()->up();
        $db->table('record1')->insert([$this->row(['id' => 1190]), $this->row(['id' => 1191])]);
        try {
            $this->migration()->down();
            $this->fail('Duplicate rows must prevent restoring the unique constraint.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('含重複組合', $exception->getMessage());
        }
        $this->assertSame(2, $db->table('record1')->count());
        $this->assertTrue($db->getSchemaBuilder()->hasIndex('record1', 'seed_record_census_trap_csp_code_index'));
    }

    public function test_rollback_restores_unique_index_when_no_duplicates_exist(): void
    {
        $this->migration()->down();
        $this->assertTrue(DB::connection('mysql2')->getSchemaBuilder()->hasIndex('record1', 'seed_record_census_trap_csp_code_unique', 'unique'));
        $this->migration()->up();
        $this->assertFalse(DB::connection('mysql2')->getSchemaBuilder()->hasIndex('record1', 'seed_record_census_trap_csp_code_unique'));
    }

    public function test_database_failure_rolls_back_preceding_rows(): void
    {
        $db = DB::connection('mysql2');
        $db->unprepared("CREATE TRIGGER fail_second_row BEFORE INSERT ON record1 WHEN NEW.csp = '方榕' BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");
        try {
            $this->save([$this->row(), $this->row(['csp' => '方榕', 'code' => 6, 'seeds' => 0])]);
            $this->fail('Expected simulated database failure.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('simulated failure', $exception->getMessage());
        }
        $this->assertSame(0, $db->table('record1')->count());
    }
}
