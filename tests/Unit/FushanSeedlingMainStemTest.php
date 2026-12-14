<?php

namespace Tests\Unit;

use App\Models\FsSeedlingSlrecord1;
use App\Models\FsSeedlingSlrecord2;
use App\Services\Fushan\SeedlingMainStemService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingMainStemTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        $db = DB::connection('mysql3');
        foreach (['slrecord', 'record1', 'record2', 'seedling_stems', 'seedling_individuals', 'seedling_records'] as $name) {
            $db->getSchemaBuilder()->create($name, function ($table) {
                $table->increments('id');
                foreach (['tag', 'mtag', 'sprout', 'ind', 'trap', 'plot', 'csp', 'x', 'y', 'census', 'ht', 'cotno', 'leafno',
                    'status', 'recruit', 'note', 'deleted_at', 'merge_to', 'year', 'month', 'date', 'alternote', 'updated_id', 'updated_at', 'source_id'] as $field) $table->string($field)->nullable();
            });
        }
        foreach (['record1', 'record2'] as $name) $db->table($name)->insert(['tag' => 'B', 'mtag' => 'B', 'census' => 60, 'year' => 2026, 'month' => 2]);
        $db->table('seedling_stems')->insert(['tag' => 'A', 'mtag' => 'A', 'sprout' => 'FALSE', 'ind' => 1]);
        $db->table('seedling_individuals')->insert(['mtag' => 'A', 'trap' => 1, 'plot' => 2, 'csp' => '測試', 'x' => 10, 'y' => 20]);
        $db->table('seedling_records')->insert(['tag' => 'A', 'census' => 59, 'status' => 'D', 'recruit' => 'T',
            'ht' => -4, 'cotno' => -4, 'leafno' => -4, 'note' => '原備註']);
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    public function test_both_entries_resolve_latest_history_without_writes_or_cross_entry_lookup(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record2')->insert(['tag' => 'A', 'mtag' => 'A', 'sprout' => 'FALSE', 'status' => 'A']);
        $service = app(SeedlingMainStemService::class);
        $db->enableQueryLog();
        foreach ([new FsSeedlingSlrecord1, new FsSeedlingSlrecord2] as $index => $table) {
            $result = $service->find(['tag' => 'A.1'], $table);
            $this->assertSame($index === 0, $result['needs_insert']);
            $this->assertSame($index === 0 ? 'D' : 'A', $result['row']['status']);
            $this->assertFalse($result['gap']);
        }
        foreach ($db->getQueryLog() as $query) $this->assertStringStartsWith('select ', strtolower($query['query']));
    }

    public function test_nonconsecutive_history_keeps_values_and_status_and_marks_gap(): void
    {
        $db = DB::connection('mysql3');
        foreach (['A', 'D', 'G', 'N', 'S'] as $status) {
            $db->table('seedling_records')->update(['census' => 55, 'status' => $status, 'ht' => -6, 'cotno' => -6, 'leafno' => -6]);
            // 較新但已刪除的調查不作為補入來源。
            $id = $db->table('seedling_records')->insertGetId(['tag' => 'A', 'census' => 59, 'status' => 'A', 'deleted_at' => '2026-12-01']);
            $result = app(SeedlingMainStemService::class)->find(['tag' => 'A.1'], new FsSeedlingSlrecord1);
            $this->assertTrue($result['gap']);
            $this->assertSame($status, $result['row']['status']);
            foreach (['ht', 'cotno', 'leafno'] as $field) $this->assertEquals(-6, $result['row'][$field]);
            $db->table('seedling_records')->where('id', $id)->delete();
        }
    }

    public function test_deleted_and_renumbered_main_stems_report_distinct_reasons(): void
    {
        $db = DB::connection('mysql3');
        $service = app(SeedlingMainStemService::class);
        $db->table('seedling_stems')->where('tag', 'A')->update(['deleted_at' => '2026-12-01']);
        try {
            $service->find(['tag' => 'A.1'], new FsSeedlingSlrecord1);
            $this->fail('Deleted main stem must be rejected');
        } catch (\DomainException $e) {
            $this->assertSame('該分支主幹被軟刪除', $e->getMessage());
        }
        $target = $db->table('seedling_stems')->insertGetId(['tag' => 'C.2']);
        $db->table('seedling_stems')->where('tag', 'A')->update(['merge_to' => $target]);
        try {
            $service->find(['tag' => 'A.1'], new FsSeedlingSlrecord1);
            $this->fail('Renumbered main stem must be rejected');
        } catch (\DomainException $e) {
            $this->assertSame('該分支的主幹已改號為 C.2', $e->getMessage());
        }
    }

    private function saveBranch(string $entry, array $changes = []): array
    {
        $branch = array_replace(['date' => '2026-02-03', 'tag' => 'A.1', 'trap' => 1, 'plot' => 2,
            'csp' => '測試', 'sprout' => 'TRUE', 'recruit' => 'R', 'ht' => 10, 'cotno' => 0, 'leafno' => 3,
            'x' => '', 'y' => '', 'note' => '', 'tofix' => ''], $changes);
        $request = \Illuminate\Http\Request::create('/', 'POST', ['entry' => $entry, 'data' => [$branch]]);
        app()->instance('request', $request);
        return app(\App\Http\Controllers\Fushan\SeedlingSaveController::class)->saverecruit($request);
    }

    public function test_saving_in_each_entry_inserts_main_and_branch_and_keeps_formal_history(): void
    {
        $db = DB::connection('mysql3');
        foreach (['1', '2'] as $entry) {
            $result = $this->saveBranch($entry);
            $this->assertSame('success', $result['recruitsavenote_type']);
            $main = $db->table('record'.$entry)->where('tag', 'A')->first();
            $this->assertSame('A', $main->status);
            foreach (['ht', 'cotno', 'leafno'] as $field) $this->assertEquals(-7, $main->$field);
            $this->assertEquals(60, $main->census);
            $this->assertEquals(2026, $main->year);
            $this->assertEquals(2, $main->month);
            $this->assertSame('2026-02-03', $main->date);
            $this->assertSame('原備註', $main->note);
            $this->assertSame('', $main->alternote);
            $this->assertSame(1, $db->table('record'.$entry)->where('tag', 'A.1')->count());
            // 補入的歷史 T 主幹亦能通過後續主表驗證，不被誤判為新增重號。
            $model = $entry === '1' ? new FsSeedlingSlrecord1 : new FsSeedlingSlrecord2;
            $this->assertSame('1', app(\App\Services\Fushan\SeedlingEntryValidator::class)->record((array) $main, $model)['pass']);
        }
        $this->assertSame('D', $db->table('seedling_records')->first()->status);
        $this->assertEquals(-4, $db->table('seedling_records')->first()->ht);
    }

    public function test_gap_is_noted_and_repeated_branches_do_not_duplicate_main(): void
    {
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->update(['census' => 55]);
        $this->saveBranch('1');
        $main = $db->table('record1')->where('tag', 'A')->first();
        $this->assertSame(['other' => '需補中間調查的舊資料'], json_decode($main->alternote, true));
        $db->table('record1')->where('tag', 'A')->update(['alternote' => '{"tag":"原有修改","other":"原有事項"}']);
        $result = $this->saveBranch('1', ['tag' => 'A.2']);
        $this->assertSame('success', $result['recruitsavenote_type']);
        $this->assertSame(1, $db->table('record1')->where('tag', 'A')->count());
        $this->assertSame('{"tag":"原有修改","other":"原有事項"}', $db->table('record1')->where('tag', 'A')->value('alternote'));
        $this->assertSame(1, $db->table('record2')->count());
    }

    public function test_same_batch_saves_main_and_branch_in_either_order_for_both_entries(): void
    {
        $db = DB::connection('mysql3');
        foreach (['1', '2'] as $entry) foreach ([false, true] as $branchFirst) {
            $tag = 'NEW'.$entry.($branchFirst ? 'B' : 'M');
            $main = ['date' => '2026-02-03', 'tag' => $tag, 'trap' => 1, 'plot' => 2, 'csp' => '測試',
                'sprout' => 'FALSE', 'recruit' => 'R', 'ht' => 10, 'cotno' => 0, 'leafno' => 3,
                'x' => 10, 'y' => 20, 'note' => '', 'tofix' => ''];
            $branch = array_replace($main, ['tag' => $tag.'.1', 'sprout' => 'TRUE', 'x' => '', 'y' => '']);
            $request = \Illuminate\Http\Request::create('/', 'POST', ['entry' => $entry,
                'data' => $branchFirst ? [$branch, $main] : [$main, $branch]]);
            app()->instance('request', $request);
            $result = app(\App\Http\Controllers\Fushan\SeedlingSaveController::class)->saverecruit($request);
            $this->assertSame('success', $result['recruitsavenote_type']);
            $this->assertSame(2, $db->table('record'.$entry)->whereIn('tag', [$tag, $tag.'.1'])->count());
            $this->assertSame([0, 1], array_keys($result['nonsavelist']));
            $db->table('record'.$entry)->whereIn('tag', [$tag, $tag.'.1'])->delete();
        }
    }

    public function test_invalid_main_below_branch_reports_original_row_and_saves_neither(): void
    {
        $branch = ['date' => '2026-02-03', 'tag' => 'NEW.1', 'trap' => 1, 'plot' => 2, 'csp' => '測試',
            'sprout' => 'TRUE', 'recruit' => 'R', 'ht' => 10, 'cotno' => 0, 'leafno' => 3,
            'x' => '', 'y' => '', 'note' => '', 'tofix' => ''];
        $main = array_replace($branch, ['tag' => 'NEW', 'sprout' => 'FALSE', 'ht' => 0, 'x' => 10, 'y' => 20]);
        $request = \Illuminate\Http\Request::create('/', 'POST', ['entry' => '1', 'data' => [$branch, $main]]);
        app()->instance('request', $request);
        $result = app(\App\Http\Controllers\Fushan\SeedlingSaveController::class)->saverecruit($request);
        $this->assertStringContainsString('第2筆資料 長度不得為 0', $result['recruitsavenote']);
        $this->assertStringContainsString('第1筆資料 該分支的主幹不存在', $result['recruitsavenote']);
        $this->assertSame('NEW.1', $result['nonsavelist'][0]['tag']);
        $this->assertSame('NEW', $result['nonsavelist'][1]['tag']);
        $this->assertSame(1, DB::connection('mysql3')->table('record1')->count());
    }

    public function test_invalid_branch_leaves_no_supplemented_main(): void
    {
        $db = DB::connection('mysql3');
        $result = $this->saveBranch('1', ['csp' => '不同種類']);
        $this->assertSame('error', $result['recruitsavenote_type']);
        $this->assertSame(1, $db->table('record1')->count());
        $db->table('seedling_stems')->update(['deleted_at' => '2026-12-01']);
        $result = $this->saveBranch('2');
        $this->assertStringContainsString('該分支主幹被軟刪除', $result['recruitsavenote']);
        $this->assertSame(1, $db->table('record2')->count());
    }

    public function test_missing_main_stem_blocks_the_branch(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('該分支的主幹不存在');
        app(SeedlingMainStemService::class)->find(['tag' => 'MISSING.1'], new FsSeedlingSlrecord2);
    }
}
