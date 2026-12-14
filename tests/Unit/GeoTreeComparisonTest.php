<?php

namespace Tests\Unit;

use App\Http\Livewire\Fushan\GeoTreeSurveyCompare;
use App\Models\User;
use App\Services\Fushan\GeoTreeComparisonService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class GeoTreeComparisonTest extends TestCase
{
    private array $original = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['fs_geo_tree_survey', 'fs_mortality'] as $name) {
            $this->original[$name] = config('database.connections.'.$name);
            config(['database.connections.'.$name => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
            DB::purge($name);
        }
        $db = DB::connection('fs_geo_tree_survey');
        foreach (['record1', 'record2', 'census5_part'] as $name) {
            $db->getSchemaBuilder()->create($name, function ($table) {
                $table->string('stemid')->primary();
                foreach (['qx', 'qy', 'sqx', 'sqy', 'show', 'date', 'status', 'code', 'dbh', 'pom', 'note', 'confirm', 'alternote'] as $field) {
                    $table->string($field)->nullable();
                }
            });
        }
        DB::connection('fs_mortality')->getSchemaBuilder()->create('tree_individuals', function ($table) {
            $table->string('stemid');
            $table->integer('is_active');
        });
        foreach (['A.1', 'A.10', 'B.0', 'C.0'] as $stemid) {
            $row = ['stemid' => $stemid, 'qx' => 0, 'qy' => 1, 'sqx' => 1, 'sqy' => 2, 'show' => $stemid === 'C.0' ? 0 : 1,
                'date' => '2026-12-01', 'dbh' => 10, 'pom' => 1.3, 'status' => 1];
            $db->table('record1')->insert($row);
            $db->table('record2')->insert([...$row, 'dbh' => 11]);
            $db->table('census5_part')->insert(['stemid' => $stemid, 'dbh' => $stemid === 'B.0' ? 5 : 10, 'pom' => 1.3]);
        }
        DB::connection('fs_mortality')->table('tree_individuals')->insert(['stemid' => 'A.10', 'is_active' => 1]);
        $this->loginAs();
    }

    protected function tearDown(): void
    {
        foreach ($this->original as $name => $config) {
            DB::purge($name);
            config(['database.connections.'.$name => $config]);
        }
        parent::tearDown();
    }

    private function loginAs(bool $scope = true): void
    {
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = '測試者';
        $user->shouldReceive('canScope')->with('fushan', 'geo-tree-survey')->andReturn($scope);
        $this->actingAs($user);
    }

    public function test_shared_core_preserves_show_and_mortality_and_previous_dbh_exclusions(): void
    {
        $db = DB::connection('fs_geo_tree_survey');
        $before = $db->table('record2')->orderBy('stemid')->get()->toJson();
        $result = app(GeoTreeComparisonService::class)->compare();
        $this->assertSame(1, $result['eligible']);
        $this->assertSame(2, $result['locked']);
        $this->assertCount(1, $result['differences']);
        $this->assertSame('A.1', $result['differences'][0]['stemid']);
        Livewire::test(GeoTreeSurveyCompare::class)->call('compare')->assertSet('hasCompared', true)
            ->assertSet('differenceCount', 1)->assertSee('M 與 -- 共 2 筆已排除')->assertSee('DBH 資料不合')
            ->call('downloadExcel')->assertFileDownloaded();
        $this->assertSame($before, $db->table('record2')->orderBy('stemid')->get()->toJson());
    }

    public function test_an_empty_eligible_list_is_not_reported_as_matching(): void
    {
        foreach (['record1', 'record2'] as $table) {
            DB::connection('fs_geo_tree_survey')->table($table)->update(['show' => 0]);
        }
        Livewire::test(GeoTreeSurveyCompare::class)->call('compare')->assertSet('eligible', 0)
            ->assertSee('目前沒有可比對的資料')->assertDontSee('兩次輸入資料皆相符');
    }

    public function test_missing_dates_block_before_comparing_and_clear_old_results(): void
    {
        $component = Livewire::test(GeoTreeSurveyCompare::class)->call('compare')->assertSet('hasCompared', true);
        $key = $component->get('resultKey');
        DB::connection('fs_geo_tree_survey')->table('record2')->where('stemid', 'A.1')->update(['date' => null]);
        $db = DB::connection('fs_geo_tree_survey');
        $db->enableQueryLog();
        $db->flushQueryLog();
        $component->call('compare')->assertSet('hasCompared', false)->assertSet('rows', [])
            ->assertSee('第二次輸入未完成（日期有缺），請檢查。');
        foreach ($db->getQueryLog() as $query) {
            $this->assertStringNotContainsString('"qx"', $query['query']);
        }
        $db->disableQueryLog();
        $this->assertFalse(session()->has($key));
        $this->assertArrayNotHasKey('xjs', $component->effects);
        $component->assertSee('比對結果');
    }

    public function test_missing_dates_on_excluded_rows_do_not_block_comparison(): void
    {
        foreach (['record1', 'record2'] as $table) {
            DB::connection('fs_geo_tree_survey')->table($table)->whereIn('stemid', ['A.10', 'B.0', 'C.0'])->update(['date' => null]);
        }
        Livewire::test(GeoTreeSurveyCompare::class)->call('compare')->assertSet('hasCompared', true)
            ->assertSet('comparisonError', '')->assertSet('eligible', 1);
    }

    public function test_failure_expiration_and_scope_do_not_leave_a_success_result(): void
    {
        $component = Livewire::test(GeoTreeSurveyCompare::class)->call('compare');
        session()->forget($component->get('resultKey'));
        $component->call('nextPage')->assertSet('hasCompared', false)->assertSee('比對結果已失效');
        $component->call('compare')->assertSet('hasCompared', true);
        DB::connection('fs_geo_tree_survey')->getSchemaBuilder()->drop('record2');
        $component->call('compare')->assertSet('hasCompared', false)->assertSee('尚未建立');
        $downloadComponent = Livewire::test(GeoTreeSurveyCompare::class);
        $this->loginAs(false);
        $component->call('compare')->assertForbidden();
        $downloadComponent->call('downloadExcel')->assertForbidden();
        Livewire::test(GeoTreeSurveyCompare::class)->assertForbidden();
    }
}
