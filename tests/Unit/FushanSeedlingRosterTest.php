<?php

namespace Tests\Unit;

use App\Http\Controllers\Fushan\SeedlingController;
use App\Http\Controllers\Fushan\SeedlingPDFController;
use App\Models\User;
use App\Services\Fushan\SeedlingRosterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FushanSeedlingRosterTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        $db = DB::connection('mysql3');
        foreach (['seedling_records', 'seedling_stems', 'seedling_individuals', 'slcov1', 'slcov2', 'slroll1', 'slroll2'] as $name) {
            $db->getSchemaBuilder()->create($name, function ($table) {
                $table->increments('id');
                foreach (['tag', 'mtag', 'sprout', 'ind', 'trap', 'plot', 'csp', 'x', 'y', 'census', 'year', 'month', 'date',
                    'ht', 'cotno', 'leafno', 'status', 'recruit', 'note', 'updated_at', 'deleted_at', 'merge_to'] as $field) $table->string($field)->nullable();
            });
        }
        $this->actingAs(new User(['is_admin' => 1, 'account' => 'tester']));
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    private function migration()
    {
        return require database_path('migrations/2026_12_11_000001_rename_fs_seedling_entry_tables.php');
    }

    private function plant(string $tag, string $recruit = 'O', string $status = 'A', array $branches = [], int $trap = 1): int
    {
        $db = DB::connection('mysql3');
        $db->table('seedling_individuals')->insert(['mtag' => $tag, 'trap' => $trap, 'plot' => 1, 'csp' => '測試', 'x' => 10, 'y' => 20]);
        $sourceId = 0;
        foreach (['' => in_array($recruit, ['T', 'S'], true) ? -2 : 10] + $branches as $suffix => $ht) {
            $stemTag = $tag.$suffix;
            $db->table('seedling_stems')->insert(['tag' => $stemTag, 'mtag' => $tag, 'sprout' => $suffix === '' ? 'FALSE' : 'TRUE', 'ind' => 1]);
            $id = $db->table('seedling_records')->insertGetId(['tag' => $stemTag, 'census' => 59, 'year' => 2025, 'month' => 8,
                'ht' => $ht, 'cotno' => $ht < 0 ? $ht : 0, 'leafno' => $ht < 0 ? $ht : 3, 'status' => $status, 'recruit' => $recruit, 'note' => '前次備註']);
            if ($suffix === '') $sourceId = $id;
        }
        return $sourceId;
    }

    public function test_tracking_rules_use_branch_measurements_and_only_latest_official_census(): void
    {
        $this->plant('A', 'O', 'A', ['.1' => 12, '.2' => -7, '.3' => -2]);
        $this->plant('T', 'T', 'A', ['.1' => -7, '.2' => -2]);
        $this->plant('S', 'S', 'A', ['.1' => 4, '.2' => -7]);
        $this->plant('N', 'S', 'N', ['.1' => -6]);
        $this->plant('D', 'O', 'D', ['.1' => 10]);
        $this->plant('OLD', 'O');
        $this->plant('DELETED', 'O');
        $this->plant('TRAP42', 'O', 'A', [], 42);
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->where('tag', 'OLD')->update(['census' => 58]);
        $db->table('seedling_stems')->where('tag', 'DELETED')->update(['deleted_at' => '2026-01-01', 'merge_to' => 999]);
        $db->enableQueryLog();
        $db->flushQueryLog();
        $rows = app(SeedlingRosterService::class)->rows();
        $this->assertSame(['A', 'A.1', 'N', 'N.1', 'S', 'S.1'], $rows->pluck('tag')->all());
        foreach ($rows as $row) $this->assertSame(60, $row->census);
        foreach ($db->getQueryLog() as $query) $this->assertStringStartsWith('select ', strtolower($query['query']));
    }

    public function test_numeric_looking_tags_remain_distinct_but_exact_duplicates_are_rejected(): void
    {
        $this->plant('1073', 'O', 'A', ['.1' => 12, '.10' => 15]);
        $tags = app(SeedlingRosterService::class)->rows()->pluck('tag')->all();
        $this->assertCount(3, $tags);
        $this->assertContains('1073.1', $tags);
        $this->assertContains('1073.10', $tags);

        $db = DB::connection('mysql3');
        $duplicate = (array) $db->table('seedling_records')->where('tag', '1073.10')->first();
        unset($duplicate['id']);
        $db->table('seedling_records')->insert($duplicate);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('最新一期調查或背景資料有重號，無法唯一建立名單。');
        app(SeedlingRosterService::class)->rows();
    }

    public function test_record_paper_needs_no_work_tables_and_keeps_previous_measurements(): void
    {
        $this->plant('A', 'R', 'A', ['.1' => 12]);
        $method = new \ReflectionMethod(SeedlingPDFController::class, 'buildRangeData');
        $data = $method->invoke(app(SeedlingPDFController::class), 1, 1);
        $this->assertSame(['A', 'A.1'], $data['record']->pluck('tag')->all());
        $this->assertEquals(10, $data['record'][0]->ht);
        $this->assertSame('R', $data['record'][0]->recruit);
        $this->assertSame(60, $data['survey']['census']);
        $this->assertSame(2026, $data['survey']['year']);
        $this->assertSame(2, $data['survey']['month']);
        $schema = DB::connection('mysql3')->getSchemaBuilder();
        foreach (['slrecord', 'record1', 'record2'] as $name) $this->assertFalse($schema->hasTable($name));
    }

    public function test_initialization_uses_identical_roster_without_creating_a_paper_table(): void
    {
        $source = $this->plant('A', 'R', 'A', ['.1' => 12]);
        $this->migration()->up();
        $controller = app(SeedlingController::class);
        $response = $controller->prepareEntry();
        $this->assertSame(route('admin.fushan.seedling.entry.1'), $response->getTargetUrl());
        $db = DB::connection('mysql3');
        $paper = app(SeedlingRosterService::class)->rows()->pluck('tag')->all();
        foreach (['record1', 'record2'] as $name) {
            $this->assertSame($paper, $db->table($name)->orderBy('tag')->pluck('tag')->all());
            $main = $db->table($name)->where('tag', 'A')->first();
            $this->assertEquals($source, $main->source_id);
            $this->assertNull($main->ht);
            $this->assertNull($main->cotno);
            $this->assertNull($main->leafno);
            $this->assertSame('O', $main->recruit);
            $this->assertSame('0000-00-00', $main->date);
            $this->assertSame('前次備註', $main->note);
        }
        $this->assertSame(317, $db->table('slcov1')->count());
        $this->assertSame(317, $db->table('slcov2')->count());
        $this->assertFalse($db->getSchemaBuilder()->hasTable('slrecord'));
        $this->assertFalse($db->getSchemaBuilder()->hasColumn('record2', 'deleted_at'));
        $this->assertFalse($db->getSchemaBuilder()->hasColumn('record2', 'alternote_completed'));
        $this->assertEquals(0, $db->table('record1')->value('alternote_completed'));
        // 本次輸入不改變紀錄紙的前次資料。
        $db->table('record1')->update(['ht' => 99, 'note' => '本次變更']);
        $this->assertEquals(10, app(SeedlingRosterService::class)->rows()[0]->ht);
        $controller->prepareEntry();
        $this->assertSame(2, $db->table('record1')->count());
        $this->assertEquals(99, $db->table('record1')->value('ht'));
    }

    public function test_migration_renames_without_overwriting_rows_and_links_source(): void
    {
        $source = $this->plant('A');
        $db = DB::connection('mysql3');
        foreach (['slrecord1', 'slrecord2'] as $name) {
            $db->getSchemaBuilder()->create($name, function ($table) {
                $table->increments('id');
                $table->string('tag');
                $table->integer('census');
                $table->string('note');
            });
            $db->table($name)->insert(['tag' => 'A', 'census' => 60, 'note' => '已輸入，保留']);
        }
        $this->migration()->up();
        foreach (['record1', 'record2'] as $name) {
            $this->assertSame('已輸入，保留', $db->table($name)->value('note'));
            $this->assertEquals($source, $db->table($name)->value('source_id'));
        }
        $this->assertFalse($db->getSchemaBuilder()->hasTable('slrecord1'));
        $this->assertFalse($db->getSchemaBuilder()->hasTable('slrecord2'));
        $this->expectException(\RuntimeException::class);
        $this->migration()->down();
    }

    public function test_migration_refuses_existing_old_and_new_tables_without_overwriting(): void
    {
        $db = DB::connection('mysql3');
        foreach (['record1', 'slrecord1'] as $name) {
            $db->getSchemaBuilder()->create($name, fn ($table) => $table->increments('id'));
            $db->table($name)->insert(['id' => 1]);
        }
        try {
            $this->migration()->up();
            $this->fail('Conflicting tables must block migration');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('新舊工作表同時存在', $exception->getMessage());
        }
        $this->assertSame(1, $db->table('record1')->count());
        $this->assertSame(1, $db->table('slrecord1')->count());
    }

    public function test_migration_refuses_incomplete_import_before_changing_any_table(): void
    {
        Storage::disk('local')->put('seedling-import/current.json', json_encode(['stage' => 'clearing']));
        try {
            $this->migration()->up();
            $this->fail('Incomplete import must block renaming');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('尚有未完成匯入', $exception->getMessage());
        }
        $this->assertFalse(DB::connection('mysql3')->getSchemaBuilder()->hasTable('record1'));
    }
    public function test_initialization_failure_rolls_back_both_entries_and_environment_rows(): void
    {
        $this->plant('A');
        $this->migration()->up();
        $db = DB::connection('mysql3');
        $db->statement("CREATE TRIGGER fail_environment BEFORE INSERT ON slcov2 BEGIN SELECT RAISE(ABORT, 'simulated environment failure'); END");
        app(SeedlingController::class)->prepareEntry();
        $this->assertNotNull(session('errors'));
        foreach (['record1', 'record2', 'slcov1', 'slcov2'] as $table) $this->assertSame(0, $db->table($table)->count());
    }

}
