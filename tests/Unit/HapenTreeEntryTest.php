<?php

namespace Tests\Unit;

use App\Http\Livewire\Hapen\TreeShowentry;
use App\Http\Livewire\Hapen\TreeCompare;
use App\Models\User;
use App\Services\Hapen\TreeEntryPreparationService;
use App\Services\Hapen\TreeEntryService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class HapenTreeEntryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        foreach (['2026_12_02_000001_create_hapen_tree_import_tables.php', '2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        $db = DB::connection('hapen_tree');
        $db->table('fs2ha_splist')->insert(['spcode' => 'TEST', 'common_name_c' => '測試樹']);
        foreach (['0001', '0002'] as $tag) {
            $db->table('fs2ha_base')->insert(['tag' => $tag, 'spcode' => 'TEST', 'qx' => 0, 'qy' => 1, 'subquad' => 'C', 'subqx' => 1, 'subqy' => 1]);
            $db->table('fs2ha_survey1999')->insert(['tag' => $tag, 'stemid' => "$tag.0", 'branch' => 0, 'dbh' => 2, 'note' => '前次備註']);
        }
        $db->table('fs2ha_survey1999')->insert(['tag' => '0001', 'stemid' => '0001.1', 'branch' => 1, 'dbh' => 1.5]);
        $this->loginAs(true);
    }

    protected function tearDown(): void
    {
        DB::purge('hapen_tree');
        parent::tearDown();
    }

    private function loginAs(bool $admin, bool $scope = true): void
    {
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = '測試者';
        $user->account = 'tester';
        $user->is_admin = $admin;
        $user->shouldReceive('canScope')->with('hapen', 'tree')->andReturn($scope);
        $this->be($user);
    }

    private function initialize(): void
    {
        (require base_path(TreeEntryPreparationService::MIGRATION))->up();
        app(TreeEntryPreparationService::class)->prepare('tester');
    }

    private function unit(): array
    {
        return ['qx' => 0, 'qy' => 1, 'sqx' => 1, 'sqy' => 1];
    }

    private function enteredRows(): array
    {
        return array_map(fn ($row) => array_replace($row, ['date' => '2027-01-02', 'dbh' => 3]), app(TreeEntryService::class)->rows('1', $this->unit()));
    }

    public function test_first_entry_populates_both_empty_tables_and_second_entry_directs_user_to_first(): void
    {
        (require base_path(TreeEntryPreparationService::MIGRATION))->up();
        Livewire::test(TreeShowentry::class, ['entry' => '2'])->assertSee('第一次輸入')->assertDontSee('wire:click="prepare"', false);
        $component = Livewire::test(TreeShowentry::class, ['entry' => '1'])->assertSee('wire:click="prepare"', false)
            ->call('prepare')->assertSet('ready', true)->assertSee('各 3 筆');
        $this->assertSame(3, DB::connection('hapen_tree')->table('record2')->count());
        $component->call('selectWorkUnit', $this->unit())->assertSet('selected', true)->assertCount('records', 3)
            ->assertDispatched('data-entry-grid-data', fn ($event, $payload) => $payload['mainStemStatusOnly'] === true);
    }

    public function test_preparation_requires_admin_and_entry_actions_require_scope(): void
    {
        $this->loginAs(false);
        Livewire::test(TreeShowentry::class)->assertDontSee('wire:click="prepare"', false)->call('prepare')->assertForbidden();
        $this->loginAs(true, false);
        Livewire::test(TreeShowentry::class)->assertForbidden();
    }

    public function test_input_uses_shared_thirty_row_pagination_only_above_the_limit(): void
    {
        $this->initialize();
        $db = DB::connection('hapen_tree');
        foreach ([30, 31, 60, 63] as $count) {
            foreach (['record1', 'record2'] as $table) {
                $row = (array) $db->table($table)->first();
                unset($row['id']);
                for ($index = $db->table($table)->count(); $index < $count; $index++) {
                    $db->table($table)->insert(array_replace($row, ['source_id' => 1000 + $index,
                        'tag' => 'PAGE'.$index, 'stemid' => 'PAGE'.$index.'.0', 'branch' => 0]));
                }
            }
            foreach (['1', '2'] as $entry) {
                $component = Livewire::test(TreeShowentry::class, ['entry' => $entry])
                    ->call('selectWorkUnit', $this->unit())->assertCount('records', $count)
                    ->assertDispatched('data-entry-grid-data', fn ($event, $payload) => $payload['pagination'] === [
                        'enabled' => true, 'pageSize' => 30, 'recordKey' => 'stemid', 'hideWhenSinglePage' => true, 'resetPage' => true,
                    ]);
                $navigation = 'id="hapen-tree-entry'.$entry.'-work-unit-grid-next"';
                if ($count > 30) {
                    $component->assertSee($navigation, false);
                } else {
                    $component->assertDontSee($navigation, false);
                }
            }
        }
        $result = app(TreeEntryService::class)->save('1', $this->unit(), $this->enteredRows(), 'tester');
        $this->assertTrue($result['ok']);
        $this->assertSame(63, $result['counts']['saved']);
        $this->assertSame(63, $db->table('record2')->whereNull('date')->count());
    }

    public function test_comparison_reports_missing_dates_and_differences_without_writes(): void
    {
        Livewire::test(TreeCompare::class)->call('compare')->assertSet('hasCompared', false)->assertSee('尚未備妥');
        $this->initialize();
        $db = DB::connection('hapen_tree');
        $incomplete = Livewire::test(TreeCompare::class)->call('compare')->assertSet('hasCompared', false)
            ->assertSee('第一次、第二次輸入未完成（日期有缺），請檢查。');
        $this->assertArrayNotHasKey('xjs', $incomplete->effects);
        $incomplete->assertSee('比對結果');
        foreach (['record1', 'record2'] as $table) {
            $db->table($table)->update(['date' => '2027-01-02', 'dbh' => 3]);
        }
        $db->table('record1')->where('stemid', '0001.0')->update(['alternote' => '{"qx":0,"other":"更正"}']);
        $db->table('record2')->where('stemid', '0001.0')->update(['alternote' => '{"other":"更正","qx":0}']);
        $component = Livewire::test(TreeCompare::class)->call('compare')
            ->assertSet('differenceCount', 0)->assertSee('兩次輸入資料皆相符');
        $component->call('downloadExcel')->assertFileDownloaded();
        $db->table('record2')->where('stemid', '0001.0')->update(['note' => '第二份不同']);
        $before = $db->table('record2')->orderBy('id')->get()->toJson();
        $component->call('compare')->assertSet('differenceCount', 1)->assertSee('note 資料不合');
        $this->assertSame($before, $db->table('record2')->orderBy('id')->get()->toJson());
        $db->table('record2')->where('stemid', '0001.0')->update(['alternote' => '{"other":"不同更正","qx":0}']);
        $component->call('compare')->assertSet('differenceCount', 2)->assertSee('特殊修改 資料不合');
        $db->table('record2')->where('stemid', '0001.0')->update(['alternote' => '{"other":"更正","qx":0}']);
        $db->table('record2')->where('stemid', '0002.0')->delete();
        $component->call('compare')->assertSet('differenceCount', 2)->assertSee('第二次輸入缺資料');
        foreach (['record1', 'record2'] as $table) {
            $db->table($table)->where('stemid', '0001.0')->update(['show' => 0]);
        }
        $component->call('compare')->assertSet('eligible', 2)->assertSet('differenceCount', 1);
    }

    public function test_comparison_paginates_and_rechecks_scope_and_expired_results(): void
    {
        $this->initialize();
        $db = DB::connection('hapen_tree');
        foreach (['record1', 'record2'] as $table) {
            $db->table($table)->update(['date' => '2027-01-02', 'dbh' => 3]);
            $row = (array) $db->table($table)->first();
            unset($row['id']);
            for ($index = 10; $index < 70; $index++) {
                $db->table($table)->insert(array_replace($row, ['source_id' => $index, 'tag' => 'T'.$index, 'stemid' => 'T'.$index.'.0']));
            }
        }
        $db->table('record2')->update(['note' => '第二次不同', 'dbh' => 4]);
        $component = Livewire::test(TreeCompare::class)->call('compare')->assertSet('differenceCount', 126)
            ->assertCount('rows', 100)->call('nextPage')->assertSet('page', 2)->assertCount('rows', 26)
            ->call('nextPage')->assertSet('page', 2)->call('previousPage')->assertSet('page', 1);
        session()->forget($component->get('resultKey'));
        $component->call('nextPage')->assertSet('hasCompared', false)->assertSee('比對結果已失效');
        $component = Livewire::test(TreeCompare::class);
        $downloadComponent = Livewire::test(TreeCompare::class);
        $this->loginAs(true, false);
        $component->call('compare')->assertForbidden();
        $downloadComponent->call('downloadExcel')->assertForbidden();
        Livewire::test(TreeCompare::class)->assertForbidden();
    }

    public function test_starting_point_is_independent_and_skips_hidden_and_dated_rows(): void
    {
        $this->initialize();
        $db = DB::connection('hapen_tree');
        $db->table('record1')->update(['date' => '2027-01-02']);
        $db->table('record1')->where('stemid', '0001.0')->update(['date' => null, 'show' => 0]);
        $db->table('record1')->where('stemid', '0001.1')->update(['date' => null, 'sqy' => 2]);
        $point = ['qx' => 0, 'qy' => 1, 'sqx' => 1, 'sqy' => 2];
        Livewire::test(TreeShowentry::class, ['entry' => '1'])
            ->assertSet('suggestedStartingPoint', $point)
            ->assertSee('尚有資料未輸入')->assertSee('小樣區 (1, 2)')
            ->call('selectWorkUnit', $point)->assertDontSee('尚有資料未輸入');
        Livewire::test(TreeShowentry::class, ['entry' => '2'])
            ->assertSet('suggestedStartingPoint', $this->unit());
        $db->table('record1')->where('show', 1)->update(['date' => '2027-01-02']);
        Livewire::test(TreeShowentry::class, ['entry' => '1'])
            ->assertSet('suggestedStartingPoint', null)->assertSee('本次需要輸入的資料皆已有日期。');
    }

    public function test_subquadrat_navigation_includes_empty_units_and_stops_at_boundaries(): void
    {
        $this->initialize();
        foreach (['1', '2'] as $entry) {
            $component = Livewire::test(TreeShowentry::class, ['entry' => $entry])
                ->call('selectWorkUnit', $this->unit())
                ->assertSet('previousUnit', null)->assertSee('特殊修改');
            $coordinates = [[1, 1], [1, 2], [2, 2], [2, 1]];
            foreach ($coordinates as $index => [$sqx, $sqy]) {
                $unit = array_replace($this->unit(), compact('sqx', 'sqy'));
                $component->call('selectWorkUnit', $unit);
                if ($index > 0) {
                    $component->assertCount('records', 0)->assertSee('目前小區沒有資料。');
                }
                if ($index < 3) {
                    $next = array_replace($this->unit(), ['sqx' => $coordinates[$index + 1][0], 'sqy' => $coordinates[$index + 1][1]]);
                    $component->assertSet('nextUnit', $next);
                } else {
                    $component->assertSet('nextUnit', null);
                }
            }
        }
        $columns = config('tree-entry.surveys.hapen_tree.columns');
        $special = collect($columns)->firstWhere('data', 'alternote');
        $this->assertTrue($special['readOnly']);
        $this->assertTrue($special['specialModification']);
        $this->assertSame('', $special['header']);
        $this->assertSame(50, $special['width']);
    }

    public function test_special_modification_opens_only_after_main_save_and_persists_json_independently(): void
    {
        $this->initialize();
        $rows = $this->enteredRows();
        $bad = $rows;
        $bad[0]['dbh'] = '';
        $component = Livewire::test(TreeShowentry::class)->call('selectWorkUnit', $this->unit());
        $component->call('saveBeforeSpecialModification', $bad, '0001.0')
            ->assertNotDispatched('tree-entry-special-open');
        $this->assertNull(DB::connection('hapen_tree')->table('record1')->first()->date);
        $component = Livewire::test(TreeShowentry::class)->call('selectWorkUnit', $this->unit());
        $component->call('saveBeforeSpecialModification', $rows, '0001.0')
            ->assertDispatched('tree-entry-special-open', fn ($event, $payload) => $payload['record']['version'] === 1);
        $data = ['stemid' => '0001.0', 'version' => 1, 'qx' => 0, 'sqx' => 2, 'b' => 0, 'csp' => '測試樹', 'pom' => 1.5, 'other' => '確認位置', 'tag' => '', 'unexpected' => '不可寫入'];
        $component->call('saveSpecialModification', $data)
            ->assertDispatched('tree-entry-special-save-result', fn ($event, $payload) => $payload['ok'] === true);
        $row = DB::connection('hapen_tree')->table('record1')->where('stemid', '0001.0')->first();
        $this->assertSame(['qx' => 0, 'sqx' => 2, 'b' => 0, 'csp' => '測試樹', 'pom' => 1.5, 'other' => '確認位置'], json_decode($row->alternote, true));
        $this->assertSame(2, $row->version);
        $this->assertSame(1, $row->sqx);
        $this->assertSame(1.3, (float) $row->pom);
        $this->assertSame('tester', $row->updated_id);
        $this->assertNull(DB::connection('hapen_tree')->table('record2')->where('stemid', '0001.0')->value('alternote'));
        $this->assertSame(1, DB::connection('hapen_tree')->table('fs2ha_base')->where('tag', '0001')->value('subqx'));
        $component = Livewire::test(TreeShowentry::class)->call('selectWorkUnit', $this->unit());
        $component->call('saveBeforeSpecialModification', app(TreeEntryService::class)->rows('1', $this->unit()), '0001.0')
            ->assertDispatched('tree-entry-special-open', fn ($event, $payload) => json_decode($payload['record']['alternote'], true)['other'] === '確認位置');
    }

    public function test_special_modification_rejects_invalid_duplicate_stale_and_out_of_unit_data(): void
    {
        $this->initialize();
        $service = app(TreeEntryService::class);
        foreach ([[], ['qx' => 10], ['qy' => 20], ['sqx' => 3], ['b' => -1], ['tag' => ['bad']], ['csp' => '不存在'], ['pom' => 0], ['other' => ['bad']], ['tag' => '0002', 'b' => 0], ['version' => 5, 'other' => '過期'], ['stemid' => '不存在', 'other' => '錯誤']] as $changes) {
            $data = array_replace(['stemid' => '0001.0', 'version' => 0], $changes);
            $this->assertFalse($service->saveSpecialModification('1', $this->unit(), $data, 'tester')['ok']);
        }
        $this->assertFalse($service->saveSpecialModification('1', array_replace($this->unit(), ['sqy' => 2]), ['stemid' => '0001.0', 'version' => 0, 'other' => '錯區'], 'tester')['ok']);
        $this->assertNull(DB::connection('hapen_tree')->table('record1')->first()->alternote);
        $this->loginAs(true, false);
        Livewire::test(TreeShowentry::class)->assertForbidden();
    }

    public function test_both_entry_pages_use_geo_style_selectors_and_quadrat_navigation(): void
    {
        $this->initialize();
        foreach (['record1', 'record2'] as $table) {
            $row = (array) DB::connection('hapen_tree')->table($table)->first();
            unset($row['id']);
            $row = array_replace($row, ['source_id' => 999, 'stemid' => 'NEXT.0', 'tag' => 'NEXT', 'qy' => 2]);
            DB::connection('hapen_tree')->table($table)->insert($row);
        }
        $next = ['qx' => 0, 'qy' => 2, 'sqx' => 1, 'sqy' => 1];
        foreach (['1', '2'] as $entry) {
            Livewire::test(TreeShowentry::class, ['entry' => $entry])
                ->call('selectWorkUnit', $this->unit())
                ->assertSee('tree-entry-work-unit-selector', false)
                ->assertSee('選擇要輸入的樣方')->assertSee('選擇小樣區')
                ->assertDontSee('workspace-entry-start', false)
                ->assertSet('previousQuadrat', null)->assertSet('nextQuadrat', $next)
                ->call('selectWorkUnit', $next)
                ->assertSet('previousQuadrat', $this->unit())->assertSet('nextQuadrat', null);
        }
    }

    public function test_missing_tables_require_migration_and_button_does_not_create_schema(): void
    {
        Livewire::test(TreeShowentry::class)->assertSee('migration')->assertDontSee('wire:click="prepare"', false)
            ->call('prepare')->assertSet('ready', false)->assertSee('請先由管理員執行');
        $this->assertFalse(\Illuminate\Support\Facades\Schema::connection('hapen_tree')->hasTable('record1'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::connection('hapen_tree')->hasTable('record2'));
    }

    public function test_valid_input_is_independent_and_uses_server_previous_measurements(): void
    {
        $this->initialize();
        $service = app(TreeEntryService::class);
        $result = $service->save('1', $this->unit(), $this->enteredRows(), 'worker');
        $this->assertTrue($result['ok']);
        $this->assertSame(3, $result['counts']['saved']);
        $row = DB::connection('hapen_tree')->table('record1')->where('stemid', '0001.0')->first();
        $this->assertSame(1, $row->version);
        $this->assertSame('worker', $row->updated_id);
        $this->assertSame('前次備註', $row->note);
        $this->assertNull(DB::connection('hapen_tree')->table('record2')->first()->date);
        $this->assertSame(2.0, (float) DB::connection('hapen_tree')->table('fs2ha_survey1999')->first()->dbh);
        $this->assertSame('noop', $service->save('1', $this->unit(), $result['rows'], 'worker')['status']);
    }

    public function test_branch_status_and_main_stem_consistency_are_validated_before_any_write(): void
    {
        $this->initialize();
        $service = app(TreeEntryService::class);
        $rows = $this->enteredRows();
        $rows[1]['status'] = '-1';
        $result = $service->save('1', $this->unit(), $rows, 'worker');
        $this->assertFalse($result['ok']);
        $this->assertSame(0, DB::connection('hapen_tree')->table('record1')->whereNotNull('date')->count());
        $rows = $this->enteredRows();
        $rows[0]['status'] = '-1';
        $rows[0]['dbh'] = 0;
        $this->assertFalse($service->save('1', $this->unit(), $rows, 'worker')['ok']);
        $rows[1]['dbh'] = 0;
        $result = $service->save('1', $this->unit(), $rows, 'worker');
        $this->assertTrue($result['ok']);
        $this->assertSame('', DB::connection('hapen_tree')->table('record1')->where('stemid', '0001.1')->value('status'));
    }

    public function test_identity_shrink_pom_and_stale_versions_are_rejected_without_losing_rows(): void
    {
        $this->initialize();
        $service = app(TreeEntryService::class);
        $rows = $this->enteredRows();
        $rows[0]['tag'] = 'other';
        $this->assertFalse($service->save('1', $this->unit(), $rows, 'worker')['ok']);
        $rows = $this->enteredRows();
        $rows[0]['dbh'] = 1;
        $result = $service->save('1', $this->unit(), $rows, 'worker');
        $this->assertContains('confirm', array_column($result['errors'], 'field'));
        $rows[0]['confirm'] = '1';
        $this->assertTrue($service->save('1', $this->unit(), $rows, 'worker')['ok']);
        $this->assertFalse($service->save('1', $this->unit(), $rows, 'other')['ok']);
        $rows = $service->rows('1', $this->unit());
        $rows[0]['pom'] = 1.5;
        $this->assertFalse($service->save('1', $this->unit(), $rows, 'worker')['ok']);
        $rows[0]['code'] = 'c';
        $rows[0]['confirm'] = '';
        $rows[0]['note'] = '測量點提高';
        $this->assertTrue($service->save('1', $this->unit(), $rows, 'worker')['ok']);
        $this->assertSame('C', DB::connection('hapen_tree')->table('record1')->where('stemid', '0001.0')->value('code'));
    }
}
