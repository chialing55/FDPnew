<?php

namespace Tests\Unit;

use App\Http\Livewire\Fushan\SeedlingImport;
use App\Models\User;
use App\Services\Fushan\SeedlingComparisonService;
use App\Services\Fushan\SeedlingImportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FushanSeedlingImportTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        $schema = DB::connection('mysql3')->getSchemaBuilder();
        foreach (['slrecord', 'record1', 'record2', 'slcov1', 'slcov2', 'slroll1', 'slroll2',
            'seedling_records', 'seedling_stems', 'seedling_individuals', 'seedling_cov', 'seedling_roll', 'seedling'] as $name) {
            $schema->create($name, function ($table) {
                $table->increments('id');
                foreach (['census', 'year', 'month', 'date', 'tag', 'mtag', 'trap', 'plot', 'csp', 'spcode', 'branch', 'ind',
                    'sprout', 'ht', 'cotno', 'leafno', 'recruit', 'status', 'x', 'y', 'cov', 'canopy', 'note', 'alternote',
                    'created_at', 'updated_at', 'updated_id', 'deleted_at', 'source_id'] as $field) $table->string($field)->nullable();
                $table->boolean('alternote_completed')->default(false);
            });
        }
        $db = DB::connection('mysql3');
        $db->table('seedling_individuals')->insert(['mtag' => 'A', 'csp' => '種類', 'trap' => 1, 'plot' => 1, 'x' => 10, 'y' => 20]);
        $db->table('seedling_stems')->insert(['tag' => 'A', 'mtag' => 'A', 'sprout' => 'FALSE']);
        $db->table('seedling_records')->insert(['tag' => 'A', 'census' => 59, 'year' => 2025, 'month' => 8]);
        $record = ['census' => 60, 'year' => 2026, 'month' => 2, 'date' => '2026-02-03', 'tag' => 'A', 'mtag' => 'A',
            'trap' => 1, 'plot' => 1, 'csp' => '種類', 'ind' => 1, 'sprout' => 'FALSE', 'ht' => 10, 'cotno' => 0,
            'leafno' => 2, 'recruit' => 'O', 'status' => 'A', 'x' => 30, 'y' => 40, 'note' => '', 'alternote' => ''];
        foreach (['record1', 'record2'] as $table) $db->table($table)->insert($record);
        foreach (['slcov1', 'slcov2'] as $table) $db->table($table)->insert([
            'year' => 2026, 'month' => 2, 'date' => '2026-02-03', 'trap' => 1, 'plot' => 1, 'cov' => 50, 'canopy' => 'U', 'note' => '',
        ]);
        $this->assertSame([], app(SeedlingComparisonService::class)->compare()['differences']);
        $this->actingAs(new User(['is_admin' => 1, 'account' => 'tester']));
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    public function test_opening_page_does_not_check_or_write_and_import_requires_manual_check(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['csp' => '待更正種類']);
        $db->enableQueryLog();
        $db->flushQueryLog();
        $component = Livewire::test(SeedlingImport::class)->assertSet('checkResult', [])
            ->assertSee('開始檢查')->assertSee('尚未執行匯入前檢查');
        $queries = $db->getQueryLog();
        $db->disableQueryLog();
        $this->assertNotEmpty($queries);
        foreach ($queries as $query) $this->assertStringStartsWith('select ', strtolower($query['query']));
        $this->assertSame('', $db->table('record1')->first()->alternote);
        $component->call('import')->assertSee('請先執行匯入前檢查');
        $this->assertSame('', $db->table('record1')->first()->alternote);
        $this->assertSame(1, $db->table('seedling_records')->count());
        $component->call('check')->assertSee('重新檢查')->assertSee('樣站、小樣區或種類不同');
        $this->assertStringContainsString('匯入前檢查：', $db->table('record1')->first()->alternote);
    }

    public function test_documents_page_never_builds_work_tables_and_handles_missing_roster(): void
    {
        $db = DB::connection('mysql3');
        $db->table('seedling_records')->update(['status' => 'A', 'ht' => 10]);
        $controller = app(\App\Http\Controllers\Fushan\SeedlingController::class);
        $request = \Illuminate\Http\Request::create('/admin/fushan/seedling/doc');
        $request->setUserResolver(fn () => auth()->user());
        foreach (['empty', 'existing', 'missing'] as $state) {
            if ($state === 'existing') $db->table('slrecord')->insert(['census' => 60]);
            if ($state === 'missing') $db->getSchemaBuilder()->drop('slrecord');
            $db->enableQueryLog();
            $db->flushQueryLog();
            $view = $controller->seedling($request);
            $queries = $db->getQueryLog();
            $db->disableQueryLog();
            foreach ($queries as $query) $this->assertStringStartsWith('select ', strtolower($query['query']));
            $this->assertEquals(60, $view->getData()['census']);
            $this->assertSame(1, $db->table('record1')->count());
        }
    }

    public function test_record_paper_creation_refuses_existing_work_data_and_incomplete_import(): void
    {
        $controller = app(\App\Http\Controllers\Fushan\SeedlingController::class);
        $response = $controller->prepareEntry();
        $this->assertStringContainsString('已有名單或輸入工作資料', session('errors')->first('entry_prepare'));
        $this->assertSame(route('admin.fushan.seedling.entry.1'), $response->getTargetUrl());
        $this->assertSame(1, DB::connection('mysql3')->table('record1')->count());
        Storage::disk('local')->put('seedling-import/current.json', json_encode(['stage' => 'clearing']));
        $controller->prepareEntry();
        $this->assertStringContainsString('尚有未完成的資料匯入', session('errors')->first('entry_prepare'));
        $this->assertSame(1, DB::connection('mysql3')->table('record1')->count());
        $route = app('router')->getRoutes()->getByName('admin.fushan.seedling.entry.prepare');
        $this->assertSame(['POST'], $route->methods());
    }

    public function test_record_paper_card_shows_creation_only_without_a_roster(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        $template = file_get_contents(resource_path('views/pages/fushan/seedling_doc.blade.php'));
        $template = preg_replace('/@extends\([^\n]+\)|@section\([^\n]+\)|@endsection/', '', $template);
        $empty = \Illuminate\Support\Facades\Blade::render($template, ['census' => null]);
        $this->assertStringContainsString('目前沒有可輸出的最新一期正式調查資料', $empty);
        $this->assertStringNotContainsString(route('admin.fushan.seedling.entry.prepare'), $empty);
        $this->assertStringNotContainsString('name="_token"', $empty);
        $this->assertStringNotContainsString('起始 Trap', $empty);
        $ready = \Illuminate\Support\Facades\Blade::render($template, ['census' => 60, 'recordSurveyYm' => '2026-02']);
        $this->assertStringContainsString('下載第60次調查 (2026-02) 的紀錄紙', $ready);
        $this->assertStringContainsString('起始 Trap', $ready);
        $this->assertStringNotContainsString(route('admin.fushan.seedling.doc.prepare'), $ready);
    }

    public function test_empty_entry_pages_show_preparation_only_on_first_entry_without_writes(): void
    {
        $db = DB::connection('mysql3');
        foreach (['record1', 'record2'] as $table) $db->table($table)->delete();
        $db->enableQueryLog();
        $db->flushQueryLog();
        $first = Livewire::test(\App\Http\Livewire\Fushan\SeedlingShowentry::class,
            ['entry' => '1', 'user' => 'tester', 'site' => 'fushan']);
        $first->assertSee('建立本次輸入表單')->assertSee(route('admin.fushan.seedling.entry.prepare'), false)
            ->assertDontSee('id="seedling-trap-selector"', false)->assertDontSee('data-data-entry-save=', false);
        $second = Livewire::test(\App\Http\Livewire\Fushan\SeedlingShowentry::class,
            ['entry' => '2', 'user' => 'tester', 'site' => 'fushan']);
        $second->assertSee('第一次輸入')->assertDontSee(route('admin.fushan.seedling.entry.prepare'), false)
            ->assertDontSee('id="seedling-trap-selector"', false);
        foreach ($db->getQueryLog() as $query) $this->assertStringStartsWith('select ', strtolower($query['query']));
        $db->disableQueryLog();
        $this->assertSame(route('admin.fushan.seedling.entry.1'),
            app(\App\Http\Controllers\Fushan\SeedlingController::class)->prepareRecordPaper()->getTargetUrl());
        $this->assertSame(0, $db->table('record1')->count());
    }

    public function test_regular_users_are_prompted_and_cannot_prepare_forms(): void
    {
        $db = DB::connection('mysql3');
        foreach (['record1', 'record2'] as $table) $db->table($table)->delete();
        $this->actingAs(new User(['is_admin' => 0, 'account' => 'assistant']));
        Livewire::test(\App\Http\Livewire\Fushan\SeedlingShowentry::class,
            ['entry' => '1', 'user' => 'assistant', 'site' => 'fushan'])
            ->assertSee('尚未建立本次輸入表單，請通知管理員建立。')
            ->assertDontSee(route('admin.fushan.seedling.entry.prepare'), false)
            ->assertDontSee('id="seedling-trap-selector"', false);
        Livewire::test(\App\Http\Livewire\Fushan\SeedlingShowentry::class,
            ['entry' => '2', 'user' => 'assistant', 'site' => 'fushan'])
            ->assertSee('請由管理員至')->assertSee('第一次輸入')
            ->assertDontSee(route('admin.fushan.seedling.entry.prepare'), false);
        try {
            app(\App\Http\Controllers\Fushan\SeedlingController::class)->prepareEntry();
            $this->fail('Non-admin preparation must be rejected');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertSame(0, $db->table('record1')->count());
        $this->assertSame(0, $db->table('record2')->count());
        $db->table('record1')->insert(['census' => 60, 'year' => 2026, 'month' => 2]);
        Livewire::test(\App\Http\Livewire\Fushan\SeedlingShowentry::class,
            ['entry' => '1', 'user' => 'assistant', 'site' => 'fushan'])
            ->assertSee('id="seedling-trap-selector"', false)
            ->assertDontSee('請通知管理員建立');
    }

    public function test_each_entry_uses_its_own_form_readiness(): void
    {
        $db = DB::connection('mysql3');
        Livewire::test(\App\Http\Livewire\Fushan\SeedlingShowentry::class,
            ['entry' => '1', 'user' => 'tester', 'site' => 'fushan'])
            ->assertSee('id="seedling-trap-selector"', false)
            ->assertDontSee(route('admin.fushan.seedling.entry.prepare'), false);
        $db->table('record2')->delete();
        Livewire::test(\App\Http\Livewire\Fushan\SeedlingShowentry::class,
            ['entry' => '2', 'user' => 'tester', 'site' => 'fushan'])
            ->assertSee('第一次輸入')->assertDontSee('id="seedling-trap-selector"', false);
    }

    public function test_empty_or_deleted_work_data_blocks_check_and_import(): void
    {
        DB::connection('mysql3')->table('record1')->update(['deleted_at' => '2026-12-10']);
        Livewire::test(SeedlingImport::class)->assertSee('目前沒有待匯入資料')
            ->assertSet('canCheck', false)->call('check')->assertSet('checkResult', [])
            ->call('import')->assertSee('目前沒有待匯入資料')->assertNoRedirect();
        $this->assertSame(1, DB::connection('mysql3')->table('seedling_records')->count());
    }

    public function test_missing_dates_block_until_input_is_complete(): void
    {
        $db = DB::connection('mysql3');
        foreach ([null, '', '   ', '0000-00-00'] as $date) {
            $db->table('record1')->update(['date' => $date]);
            Livewire::test(SeedlingImport::class)->assertSet('canCheck', false)
                ->assertSee('資料尚未輸入完成')->call('check')->assertSet('checkResult', []);
            $this->assertSame('', $db->table('record1')->first()->alternote);
        }
        $db->table('record1')->update(['date' => '2026-02-03']);
        Livewire::test(SeedlingImport::class)->assertSet('canCheck', true)->call('check')->assertSet('checkResult.issues', []);
    }

    public function test_pending_special_modification_invalidates_a_previous_pass(): void
    {
        $component = Livewire::test(SeedlingImport::class)->call('check')->assertSet('checkResult.issues', []);
        DB::connection('mysql3')->table('record1')->update(['alternote' => '待處理', 'alternote_completed' => false]);
        $component->call('import')->assertSee('特殊修改尚未完成')->assertSet('canCheck', false)
            ->assertSet('checkResult', [])->assertNoRedirect();
        $this->assertSame(1, DB::connection('mysql3')->table('seedling_records')->count());
    }

    public function test_feedback_uses_standard_success_and_error_styles(): void
    {
        $component = Livewire::test(SeedlingImport::class)->call('check')
            ->assertSet('importNoteType', 'success')->assertSee('app-feedback-note--success', false);
        DB::connection('mysql3')->table('record1')->update(['csp' => '待更正種類']);
        $component->call('check')->assertSet('importNoteType', 'error')->assertSee('app-feedback-note--error', false);
        DB::connection('mysql3')->table('record1')->update(['csp' => '種類', 'alternote_completed' => true]);
        $component->call('check')->assertSet('importNoteType', 'success');
        DB::connection('mysql3')->getSchemaBuilder()->drop('seedling');
        $component->call('import')->assertSet('importNoteType', 'error')->assertSee('app-feedback-note--error', false);
    }

    public function test_null_cov_note_is_saved_as_empty_string_in_non_nullable_column(): void
    {
        $db = DB::connection('mysql3');
        $db->getSchemaBuilder()->table('seedling_cov', fn ($table) => $table->string('note')->nullable(false)->change());
        foreach (['slcov1', 'slcov2'] as $table) $db->table($table)->update(['note' => null]);
        $result = app(SeedlingImportService::class)->run('tester');
        $this->assertSame('completed', $result['stage']);
        $this->assertSame('', $db->table('seedling_cov')->first()->note);
        $this->assertNull($db->table('slcov_202602')->first()->note);
    }

    public function test_combined_import_backs_up_original_rebuilds_and_clears_only_after_success(): void
    {
        $service = app(SeedlingImportService::class);
        $this->assertSame([], $service->check()['issues']);
        $result = $service->run('tester');
        $this->assertSame('completed', $result['stage']);
        $db = DB::connection('mysql3');
        $this->assertSame(2, $db->table('seedling_records')->count());
        $this->assertEquals(60, $db->table('seedling_cov')->first()->census);
        $this->assertEquals(30, $db->table('seedling_individuals')->first()->x);
        $this->assertEquals(40, $db->table('seedling_individuals')->first()->y);
        $this->assertSame(2, $db->table('seedling')->count());
        foreach (['record_202602', 'slcov_202602', 'seedling_202602'] as $table) $this->assertGreaterThan(0, $db->table($table)->count());
        foreach (['slrecord', 'record1', 'record2', 'slcov1', 'slcov2', 'slroll1', 'slroll2'] as $table) $this->assertSame(0, $db->table($table)->count());
        $this->assertNotEmpty($service->check()['issues']);
    }

    public function test_missing_old_stem_is_automatically_noted_and_completion_alone_does_not_pass(): void
    {
        $db = DB::connection('mysql3');
        $db->table('seedling_stems')->update(['deleted_at' => '2026-12-10']);
        $component = Livewire::test(SeedlingImport::class)->call('check')->assertSee('舊苗找不到有效個體或枝幹')
            ->assertNoRedirect()->assertDontSee('加入並前往特殊修改');
        $note = json_decode($db->table('record1')->first()->alternote, true);
        $this->assertSame('匯入前檢查：舊苗找不到有效個體或枝幹', $note['other']);
        $this->assertEquals(0, $db->table('record1')->first()->alternote_completed);
        $db->table('record1')->update(['alternote_completed' => true]);
        $component->call('check')->assertSee('舊苗找不到有效個體或枝幹');
        $this->assertEquals(0, $db->table('record1')->first()->alternote_completed);
        $db->table('seedling_stems')->update(['deleted_at' => null]);
        $db->table('record1')->update(['alternote_completed' => true]);
        $component->call('check')->assertSet('checkResult.issues', []);
    }

    public function test_errors_are_automatically_noted_once_without_inputs_buttons_or_redirects(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['csp' => '待更正種類', 'alternote' => '{"tag":"原有改號內容"}', 'alternote_completed' => true]);
        $other = (array) $db->table('record1')->first();
        unset($other['id']);
        $other = array_replace($other, ['tag' => 'B', 'mtag' => 'B', 'alternote' => '']);
        $db->table('record1')->insert($other);
        $component = Livewire::test(SeedlingImport::class)->call('check')->assertNoRedirect()
            ->assertDontSee('加入並前往特殊修改')->assertDontSee('textarea', false)
            ->assertSee('樣站、小樣區或種類不同');
        $this->assertCount(1, collect($component->get('checkResult.issues'))->where('work_id', 1));
        $first = json_decode($db->table('record1')->find(1)->alternote, true);
        $this->assertSame('原有改號內容', $first['tag']);
        $this->assertSame('匯入前檢查：工作資料與有效個體的樣站、小樣區或種類不同', $first['other']);
        $this->assertStringContainsString('匯入前檢查：舊苗找不到有效個體或枝幹', $db->table('record1')->find(2)->alternote);
        $this->assertStringContainsString('import-issue-work-2', $component->html());
        $component->call('check')->assertNoRedirect();
        $this->assertSame($first, json_decode($db->table('record1')->find(1)->alternote, true));
    }

    public function test_check_note_is_appended_to_existing_json_without_overwriting_any_fields(): void
    {
        $db = DB::connection('mysql3');
        $original = ['tag' => '原有改號內容', 'csp' => '原有種類更正', 'other' => '原有其他修改事項'];
        $db->table('record1')->update(['csp' => '待更正種類', 'alternote_completed' => true,
            'alternote' => json_encode($original, JSON_UNESCAPED_UNICODE)]);
        $component = Livewire::test(SeedlingImport::class)->call('check');
        $updated = json_decode($db->table('record1')->first()->alternote, true);
        $this->assertSame($original['tag'], $updated['tag']);
        $this->assertSame($original['csp'], $updated['csp']);
        $this->assertSame("原有其他修改事項\n匯入前檢查：工作資料與有效個體的樣站、小樣區或種類不同", $updated['other']);
        $this->assertEquals(0, $db->table('record1')->first()->alternote_completed);
        $component->call('check');
        $this->assertSame($updated, json_decode($db->table('record1')->first()->alternote, true));
    }

    public function test_pending_completion_alone_does_not_append_a_check_note(): void
    {
        $db = DB::connection('mysql3');
        $original = '{"other":"原有待處理事項"}';
        $db->table('record1')->update(['alternote' => $original]);
        Livewire::test(SeedlingImport::class)->call('check')->assertSee('特殊修改尚未完成')->assertSet('canCheck', false)->assertSet('checkResult', [])->assertNoRedirect();
        $this->assertSame($original, $db->table('record1')->first()->alternote);
        $this->assertNull($db->table('record1')->first()->updated_id);
    }

    public function test_automatic_note_does_not_overwrite_existing_content_when_too_long(): void
    {
        $db = DB::connection('mysql3');
        $original = json_encode(['other' => str_repeat('字', 230)], JSON_UNESCAPED_UNICODE);
        $db->table('record1')->update(['csp' => '待更正種類', 'alternote' => $original, 'alternote_completed' => true]);
        Livewire::test(SeedlingImport::class)->call('check')->assertSee('特殊修改內容超過欄位長度')->assertNoRedirect();
        $this->assertSame($original, $db->table('record1')->first()->alternote);
        $this->assertNull($db->table('record1')->first()->updated_id);
    }

    public function test_import_does_not_require_saved_comparison_proof(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['note' => '已確認修正', 'alternote' => '確認', 'alternote_completed' => true]);
        $this->assertSame([], app(SeedlingImportService::class)->check()['issues']);
        $db->table('record2')->update(['note' => '變更原始資料']);
        Storage::disk('local')->assertMissing('seedling-import/comparison.json');
        $this->assertSame([], app(SeedlingImportService::class)->check()['issues']);
    }

    public function test_retired_paper_table_is_not_cleared_by_the_new_import(): void
    {
        $db = DB::connection('mysql3');
        $db->table('slrecord')->insert((array) $db->table('record1')->first());
        app(SeedlingImportService::class)->run('tester');
        $this->assertSame(1, $db->table('slrecord')->count());
        $this->assertSame(0, $db->table('record1')->count());
        $this->assertSame(0, $db->table('record2')->count());
        $this->assertTrue($db->getSchemaBuilder()->hasTable('record_202602'));
    }

    public function test_existing_backup_with_different_content_blocks_import_without_clearing(): void
    {
        $db = DB::connection('mysql3');
        $db->statement('CREATE TABLE record_202602 AS SELECT * FROM record2');
        $db->table('record_202602')->update(['note' => '另一份資料']);
        try {
            app(SeedlingImportService::class)->run('tester');
            $this->fail('不符的備份必須阻擋');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('與來源內容不符', $e->getMessage());
        }
        $this->assertSame(1, $db->table('seedling_records')->count());
        $this->assertSame(1, $db->table('record1')->count());
    }

    public function test_retry_after_partial_import_does_not_duplicate_records_or_cov(): void
    {
        $service = app(SeedlingImportService::class);
        $db = DB::connection('mysql3');
        $this->insertRolls([['tag' => 'R1', 'plot' => 1], ['tag' => 'R1', 'plot' => 2]]);
        // 在匯入後、重建時失敗，工作表仍保留。
        $db->getSchemaBuilder()->drop('seedling');
        try {
            $service->run('tester');
            $this->fail('應在整併表缺少時停止');
        } catch (\Throwable $e) {
            $this->assertSame(2, $db->table('seedling_records')->count());
            $this->assertSame(1, $db->table('seedling_cov')->count());
            $this->assertSame(2, $db->table('seedling_roll')->count());
            $this->assertSame(1, $db->table('record1')->count());
        }
        $db->statement('CREATE TABLE seedling AS SELECT * FROM seedling_records WHERE 1=0');
        $result = $service->run('tester');
        $this->assertSame('completed', $result['stage']);
        $this->assertSame(2, $db->table('seedling_records')->count());
        $this->assertSame(1, $db->table('seedling_cov')->count());
        $this->assertSame(2, $db->table('seedling_roll')->count());
    }

    private function insertRolls(array $rows): void
    {
        foreach (['slroll1', 'slroll2'] as $table) {
            foreach ($rows as $row) DB::connection('mysql3')->table($table)->insert($row + [
                'year' => 2026, 'month' => 2, 'date' => '2026-02-03', 'trap' => 1, 'plot' => 1, 'note' => '', 'updated_id' => 'entry',
            ]);
        }
    }

    public function test_rings_are_imported_with_census_and_duplicate_tags_are_kept(): void
    {
        $this->insertRolls([['tag' => 'J507', 'plot' => 2], ['tag' => 'J507', 'plot' => 3, 'note' => '撿到環。']]);
        $result = app(SeedlingImportService::class)->run('tester');
        $this->assertSame('completed', $result['stage']);
        $this->assertSame(2, $result['counts']['roll']);
        $rolls = DB::connection('mysql3')->table('seedling_roll')->orderBy('plot')->get();
        $this->assertCount(2, $rolls);
        $this->assertEquals([60, 60], $rolls->pluck('census')->all());
        $this->assertSame(['J507', 'J507'], $rolls->pluck('tag')->all());
        $this->assertNull($rolls[0]->note);
        $this->assertSame('撿到環。', $rolls[1]->note);
        $this->assertSame('tester', $rolls[0]->updated_id);
        $this->assertSame(2, DB::connection('mysql3')->table('slroll_202602')->count());
        $this->assertSame(0, DB::connection('mysql3')->table('slroll1')->count());
    }

    public function test_existing_rings_for_the_census_block_import_before_writes(): void
    {
        $db = DB::connection('mysql3');
        $this->insertRolls([['tag' => 'R1']]);
        $db->table('seedling_roll')->insert(['census' => 60, 'year' => 2026, 'month' => 2, 'date' => '2026-02-03', 'trap' => 1, 'plot' => 1, 'tag' => 'OLD']);
        $issues = app(SeedlingImportService::class)->check()['issues'];
        $this->assertContains('同一期次已有撿到環資料或內容不符，請先盤點。', array_column($issues, 'message'));
        $this->assertSame(1, $db->table('seedling_records')->count());
    }

    public function test_retention_uses_census_not_table_suffix_and_keeps_four_surveys(): void
    {
        $db = DB::connection('mysql3');
        foreach ([54 => '202101', 55 => '202302', 56 => '202402', 57 => '202408', 58 => '202502'] as $census => $suffix) {
            foreach (['slrecord' => 'record2', 'slcov' => 'slcov1', 'slroll' => 'slroll1', 'seedling' => 'seedling_records'] as $prefix => $source) {
                $db->statement("CREATE TABLE {$prefix}_{$suffix} AS SELECT * FROM {$source}");
                if (in_array($prefix, ['slrecord', 'seedling'], true)) $db->table($prefix . '_' . $suffix)->update(['census' => $census]);
            }
        }
        app(SeedlingImportService::class)->run('tester');
        $schema = $db->getSchemaBuilder();
        foreach (['202101', '202302'] as $suffix) foreach (['slrecord', 'slcov', 'seedling'] as $prefix) $this->assertFalse($schema->hasTable($prefix . '_' . $suffix));
        foreach (['202402', '202408', '202502'] as $suffix) $this->assertTrue($schema->hasTable('slrecord_' . $suffix));
        $this->assertTrue($schema->hasTable('record_202602'));
        foreach (['202101', '202302'] as $suffix) $this->assertFalse($schema->hasTable('slroll_' . $suffix));
        foreach (['202402', '202408', '202502', '202602'] as $suffix) $this->assertTrue($schema->hasTable('slroll_' . $suffix));
    }

    public function test_slroll_backup_without_identifiable_census_prevents_old_backup_deletion(): void
    {
        $db = DB::connection('mysql3');
        $db->statement('CREATE TABLE slroll_201908 AS SELECT * FROM slroll1');
        $result = app(SeedlingImportService::class)->run('tester');
        $this->assertStringContainsString('未刪除舊備份', $result['retention']);
        $this->assertTrue($db->getSchemaBuilder()->hasTable('slroll_201908'));
        $this->assertTrue($db->getSchemaBuilder()->hasTable('slroll_202602'));
    }

    public function test_unidentified_backup_prevents_any_old_backup_deletion(): void
    {
        $db = DB::connection('mysql3');
        $db->statement('CREATE TABLE slcov_199901 AS SELECT * FROM slcov1');
        $result = app(SeedlingImportService::class)->run('tester');
        $this->assertStringContainsString('未刪除舊備份', $result['retention']);
        $this->assertTrue($db->getSchemaBuilder()->hasTable('slcov_199901'));
    }

    public function test_new_branch_does_not_overwrite_individual_coordinates_with_zero(): void
    {
        $db = DB::connection('mysql3');
        $row = (array) $db->table('record1')->first();
        unset($row['id']);
        $row = array_replace($row, ['tag' => 'A.1', 'sprout' => 'TRUE', 'recruit' => 'R', 'x' => 0, 'y' => 0]);
        foreach (['record1', 'record2'] as $table) $db->table($table)->insert($row);
        app(SeedlingComparisonService::class)->compare();
        $check = app(SeedlingImportService::class)->check();
        $this->assertSame([], $check['issues']);
        $this->assertSame(1, $check['counts']['stems']);
        app(SeedlingImportService::class)->run('tester');
        $this->assertEquals(30, $db->table('seedling_individuals')->first()->x);
        $this->assertSame(2, $db->table('seedling_stems')->count());
        $this->assertSame(3, $db->table('seedling_records')->count());
    }

    public function test_seedling_grown_past_one_cm_dbh_is_imported_as_existing_recruit_s(): void
    {
        $db = DB::connection('mysql3');
        foreach (['record1', 'record2'] as $table) {
            $db->table($table)->update(['recruit' => 'S', 'status' => 'A', 'ht' => -2, 'cotno' => -2, 'leafno' => -2]);
        }
        $service = app(SeedlingImportService::class);
        $this->assertSame([], $service->check()['issues']);
        $service->run('tester');
        $record = $db->table('seedling_records')->where('census', 60)->first();
        $this->assertSame('S', $record->recruit);
        $this->assertSame('A', $record->status);
        foreach (['ht', 'cotno', 'leafno'] as $field) $this->assertEquals(-2, $record->$field);
        $this->assertSame(1, $db->table('seedling_individuals')->count());
        $this->assertSame(1, $db->table('seedling_stems')->count());
    }

    public function test_status_s_is_rejected_as_an_invalid_life_status(): void
    {
        DB::connection('mysql3')->table('record1')->update(['status' => 'S']);
        $this->assertNotEmpty(app(SeedlingImportService::class)->check()['issues']);
        $this->assertSame(1, DB::connection('mysql3')->table('seedling_records')->count());
    }

    public function test_recruit_s_requires_existing_valid_stem(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['recruit' => 'S']);
        $db->table('slrecord')->insert((array) $db->table('record1')->first());
        $db->table('seedling_stems')->update(['deleted_at' => '2026-12-10']);
        $messages = implode(' ', array_column(app(SeedlingImportService::class)->check()['issues'], 'message'));
        $this->assertStringContainsString('舊苗找不到有效個體或枝幹', $messages);
    }

    public function test_missing_coordinate_code_is_accepted_and_preserved_by_import(): void
    {
        $db = DB::connection('mysql3');
        foreach (['record1', 'record2'] as $table) $db->table($table)->update(['x' => -1, 'y' => -1]);
        app(SeedlingComparisonService::class)->compare();
        $service = app(SeedlingImportService::class);
        $this->assertSame([], $service->check()['issues']);
        $service->run('tester');
        $this->assertEquals(-1, $db->table('seedling_individuals')->first()->x);
        $this->assertEquals(-1, $db->table('seedling_individuals')->first()->y);
        $this->assertEquals(-1, $db->table('record_202602')->first()->x);
    }

    public function test_other_negative_or_out_of_range_coordinates_are_rejected(): void
    {
        $db = DB::connection('mysql3');
        foreach ([-2, -0.5, 101] as $value) {
            foreach (['record1', 'record2'] as $table) $db->table($table)->update(['x' => $value, 'y' => $value]);
            app(SeedlingComparisonService::class)->compare();
            $messages = implode(' ', array_column(app(SeedlingImportService::class)->check()['issues'], 'message'));
            $this->assertStringContainsString('X 須為 0～100；缺資料請填 -1。', $messages);
            $this->assertStringContainsString('Y 須為 0～100；缺資料請填 -1。', $messages);
        }
        $this->assertSame(1, $db->table('seedling_records')->count());
    }

    public function test_deleted_work_does_not_affect_import_period_or_missing_dates(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->insert(['tag' => 'DELETED', 'mtag' => 'DELETED', 'census' => 99,
            'year' => 1900, 'month' => 0, 'date' => '', 'deleted_at' => '2026-12-10']);
        $service = app(SeedlingImportService::class);
        $check = $service->check();
        $this->assertSame([], $check['issues']);
        $this->assertSame(60, $check['census']);
        $this->assertSame(1, $check['counts']['records']);
        $this->assertSame(1, $check['counts']['deleted']);
        $service->run('tester');
        $this->assertSame(0, $db->table('seedling_records')->where('tag', 'DELETED')->count());
    }

    public function test_new_individual_and_main_stem_are_created_with_species_code(): void
    {
        $originalCatalog = config('database.connections.plant_catalog');
        config(['database.connections.plant_catalog' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('plant_catalog');
        try {
            $catalog = DB::connection('plant_catalog');
            $catalog->getSchemaBuilder()->create('site_species', function ($table) {
                $table->string('site');
                $table->string('csp');
                $table->string('spcode');
            });
            $catalog->table('site_species')->insert(['site' => 'fushan', 'csp' => '種類', 'spcode' => 'TESTSP']);
            $db = DB::connection('mysql3');
            $row = (array) $db->table('record1')->first();
            unset($row['id']);
            $row = array_replace($row, ['tag' => 'B', 'mtag' => 'B', 'recruit' => 'R']);
            foreach (['record1', 'record2'] as $table) $db->table($table)->insert($row);
            app(SeedlingComparisonService::class)->compare();
            $this->assertSame([], app(SeedlingImportService::class)->check()['issues']);
            app(SeedlingImportService::class)->run('tester');
            $this->assertSame('TESTSP', $db->table('seedling_individuals')->where('mtag', 'B')->first()->spcode);
            $this->assertSame('B', $db->table('seedling_stems')->where('tag', 'B')->first()->mtag);
        } finally {
            DB::purge('plant_catalog');
            config(['database.connections.plant_catalog' => $originalCatalog]);
        }
    }

    public function test_interrupted_clearing_resumes_without_reimporting(): void
    {
        $service = app(SeedlingImportService::class);
        $service->run('tester');
        $disk = Storage::disk('local');
        $receipt = json_decode($disk->get('seedling-import/current.json'), true);
        $receipt['stage'] = 'clearing';
        $receipt['cleared'] = ['slrecord', 'record1', 'record2'];
        $disk->put('seedling-import/current.json', json_encode($receipt));
        $this->assertTrue($service->check()['resuming']);
        Livewire::test(SeedlingImport::class)->assertSet('canCheck', true)->assertSee('有未完成的處理進度')
            ->call('check')->assertSet('checkResult.issues', [])->call('import')->assertSet('completed', true);
        $this->assertSame('completed', json_decode($disk->get('seedling-import/current.json'), true)['stage']);
        $this->assertSame(2, DB::connection('mysql3')->table('seedling_records')->count());
    }

    public function test_new_data_in_a_cleared_work_table_is_not_deleted_on_retry(): void
    {
        $service = app(SeedlingImportService::class);
        $service->run('tester');
        $disk = Storage::disk('local');
        $receipt = json_decode($disk->get('seedling-import/current.json'), true);
        $receipt['stage'] = 'clearing';
        $disk->put('seedling-import/current.json', json_encode($receipt));
        DB::connection('mysql3')->table('record1')->insert(['tag' => 'NEXT', 'census' => 61]);
        try {
            $service->run('tester');
            $this->fail('不可清除新資料');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('已清理的工作表又有資料', $e->getMessage());
        }
        $this->assertSame('NEXT', DB::connection('mysql3')->table('record1')->first()->tag);
    }

    public function test_uncompleted_special_modification_and_duplicate_cov_block_before_writes(): void
    {
        $db = DB::connection('mysql3');
        $db->table('record1')->update(['alternote' => '待處理']);
        $row = (array) $db->table('slcov1')->first();
        unset($row['id']);
        $db->table('slcov1')->insert($row);
        $messages = implode(' ', array_column(app(SeedlingImportService::class)->check()['issues'], 'message'));
        $this->assertStringContainsString('特殊修改尚未勾選完成', $messages);
        $this->assertStringContainsString('覆蓋度有重複', $messages);
        $this->assertSame(1, $db->table('seedling_records')->count());
        $this->assertFalse($db->getSchemaBuilder()->hasTable('record_202602'));
    }

    public function test_each_public_action_requires_admin(): void
    {
        $component = new SeedlingImport;
        $this->actingAs(new User(['is_admin' => 0]));
        foreach (['check', 'import'] as $method) {
            try {
                $component->$method();
                $this->fail('非管理員不得執行');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
    }
    public function test_failed_analysis_rebuild_preserves_previous_analysis_data(): void
    {
        $db = DB::connection('mysql3');
        $db->table('seedling')->insert(['tag' => 'PREVIOUS', 'census' => 58]);
        $before = $db->table('seedling')->get()->toJson();
        $db->statement("CREATE TRIGGER fail_analysis_rebuild BEFORE INSERT ON seedling BEGIN SELECT RAISE(ABORT, 'simulated rebuild failure'); END");
        try {
            (new \ReflectionMethod(SeedlingImportService::class, 'rebuildAnalysis'))->invoke(app(SeedlingImportService::class));
            $this->fail('Expected analysis rebuild to fail');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('simulated rebuild failure', $exception->getMessage());
        }
        $this->assertSame($before, $db->table('seedling')->get()->toJson());
        $this->assertSame(1, $db->table('seedling_records')->count());
    }

}
