<?php

namespace Tests\Unit;

use App\Http\Livewire\Fushan\SeedlingCompare;
use App\Models\User;
use App\Services\Fushan\SeedlingComparisonService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FushanSeedlingComparisonTest extends TestCase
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
        foreach (['slcov1', 'slcov2', 'record1', 'record2', 'slroll1', 'slroll2'] as $name) {
            $schema->create($name, function ($table) {
                $table->increments('id');
                foreach (['year', 'month', 'date', 'trap', 'plot', 'cov', 'canopy', 'note', 'census', 'tag', 'mtag',
                    'csp', 'ht', 'cotno', 'leafno', 'ind', 'recruit', 'status', 'sprout', 'x', 'y', 'alternote', 'updated_at', 'updated_id', 'source_id'] as $field) {
                    $table->string($field)->nullable();
                }
            });
        }
        foreach (['1', '2'] as $entry) {
            DB::connection('mysql3')->table('slcov'.$entry)->insert(['year' => 2026, 'month' => 12, 'date' => '2026-12-01', 'trap' => 3, 'plot' => 1, 'cov' => 0, 'canopy' => 'U']);
            DB::connection('mysql3')->table('record'.$entry)->insert(['year' => 2026, 'month' => 12, 'census' => 60,
                'date' => '2026-12-01', 'trap' => 3, 'plot' => 1, 'tag' => 'A', 'ht' => 10, 'alternote' => '{}']);
        }
        $this->loginAs();
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    private function loginAs(bool $scope = true): void
    {
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = '測試者';
        $user->shouldReceive('canScope')->with('fushan', 'seedling')->andReturn($scope);
        $this->actingAs($user);
    }

    private function snapshot(): array
    {
        return array_map(fn ($table) => DB::connection('mysql3')->table($table)->orderBy('id')->get()->toJson(),
            ['slcov1', 'slcov2', 'record1', 'record2', 'slroll1', 'slroll2']);
    }

    public function test_all_data_types_use_shared_comparison_and_remain_read_only(): void
    {
        $db = DB::connection('mysql3');
        $db->table('slcov2')->update(['cov' => 25]);
        $db->table('record2')->update(['ht' => 11, 'alternote' => '{"other":"<script>bad()</script>"}', 'updated_id' => 'different']);
        $db->table('slroll1')->insert(['year' => 2026, 'month' => 12, 'date' => '2026-12-01', 'trap' => 9, 'plot' => 2, 'tag' => 'R']);
        // 環境 042 延續舊排除範圍，不能影響聯集或結果。
        $db->table('slcov1')->insert(['year' => 2026, 'month' => 12, 'trap' => 42, 'plot' => 1, 'cov' => 99]);
        $before = $this->snapshot();
        $component = Livewire::test(SeedlingCompare::class)->assertSet('hasCompared', false)->call('compare')
            ->assertSet('hasCompared', true)->assertSet('eligible', 3)->assertSet('differenceCount', 4)
            ->assertSee('覆蓋度 資料不合')->assertSee('長度 資料不合')->assertSee('特殊修改 資料不合')
            ->assertSee('第二次輸入缺資料')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>bad()', false);
        $this->assertSame($before, $this->snapshot());
        $this->assertSame(3, count($component->get('counts')));
    }

    public function test_environment_union_and_duplicates_are_reported(): void
    {
        $db = DB::connection('mysql3');
        $db->table('slcov2')->insert(['year' => 2026, 'month' => 12, 'date' => '2026-12-01', 'trap' => 8, 'plot' => 2]);
        $db->table('record1')->insert(['year' => 2026, 'month' => 12, 'census' => 60, 'date' => '2026-12-01', 'trap' => 3, 'plot' => 1, 'tag' => 'A']);
        $result = app(SeedlingComparisonService::class)->compare();
        $this->assertCount(2, $result['differences']);
        $messages = implode(' ', array_column($result['differences'], 'message'));
        $this->assertStringContainsString('第一次輸入缺資料', $messages);
        $this->assertStringContainsString('配對欄位重複', $messages);
    }

    public function test_missing_dates_in_either_entry_block_comparison_and_notify_without_writes(): void
    {
        $db = DB::connection('mysql3');
        foreach (['slcov1', 'record2', 'slroll1'] as $table) {
            if ($table === 'slroll1') {
                $db->table($table)->insert(['year' => 2026, 'month' => 12, 'date' => '2026-12-01', 'trap' => 9, 'plot' => 1, 'tag' => 'R']);
            }
            foreach ([null, '', '0000-00-00', '   '] as $date) {
                $component = Livewire::test(SeedlingCompare::class)->call('compare')->assertSet('hasCompared', true);
                $oldKey = $component->get('resultKey');
                $db->table($table)->update(['date' => $date]);
                $before = $this->snapshot();
                $side = str_ends_with($table, '1') ? '第一次' : '第二次';
                $message = $side.'輸入未完成（日期有缺），請檢查。';
                $db->enableQueryLog();
                $db->flushQueryLog();
                $component->call('compare')->assertSet('hasCompared', false)->assertSet('rows', [])
                    ->assertSet('comparisonError', $message)->assertSee($message);
                $queries = $db->getQueryLog();
                $db->disableQueryLog();
                foreach ($queries as $query) {
                    $this->assertFalse(str_starts_with(strtolower(ltrim($query['query'])), 'select *'));
                }
                $this->assertArrayNotHasKey('xjs', $component->effects);
                $component->assertSee('比對結果');
                $this->assertFalse(session()->has($oldKey));
                $this->assertSame($before, $this->snapshot());
                $db->table($table)->update(['date' => '2026-12-01']);
            }
        }
        $db->table('slcov1')->update(['date' => '']);
        $db->table('record2')->update(['date' => null]);
        Livewire::test(SeedlingCompare::class)->call('compare')->assertSet('hasCompared', false)
            ->assertSee('第一次、第二次輸入未完成（日期有缺），請檢查。');
    }

    public function test_empty_ring_lists_and_system_fields_do_not_create_false_differences(): void
    {
        DB::connection('mysql3')->table('record2')->update(['updated_id' => 'other', 'updated_at' => '2026-12-08']);
        Livewire::test(SeedlingCompare::class)->call('compare')->assertSet('differenceCount', 0)->assertSee('兩次輸入資料皆相符');
    }

    public function test_management_and_source_fields_are_hidden_from_comparison(): void
    {
        $db = DB::connection('mysql3');
        $schema = $db->getSchemaBuilder();
        $schema->table('record1', function ($table) {
            $table->boolean('alternote_completed')->default(false);
            $table->timestamp('deleted_at')->nullable();
        });
        $db->table('record1')->update(['source_id' => 12, 'alternote_completed' => true]);
        $db->table('record2')->update(['source_id' => 99]);
        $this->assertFalse($schema->hasColumn('record2', 'alternote_completed'));
        $this->assertFalse($schema->hasColumn('record2', 'deleted_at'));
        Livewire::test(SeedlingCompare::class)->call('compare')->assertSet('differenceCount', 0);
    }

    public function test_missing_tables_and_mismatched_surveys_invalidate_previous_results_and_export(): void
    {
        $component = Livewire::test(SeedlingCompare::class)->call('compare')->assertSet('hasCompared', true);
        $db = DB::connection('mysql3');
        $db->table('record2')->update(['census' => 61]);
        $component->call('compare')->assertSet('hasCompared', false)->assertSee('不同 census');
        $db->getSchemaBuilder()->drop('slroll2');
        $component->call('compare')->assertSet('hasCompared', false)->assertSee('尚未建立');
    }

    public function test_excel_requires_a_successful_snapshot_and_pdf_is_removed(): void
    {
        Livewire::test(SeedlingCompare::class)->call('downloadExcel')->assertNoFileDownloaded()
            ->assertSee('請重新開始比對後再下載 Excel');
        $this->assertNull(app('router')->getRoutes()->getByName('admin.fushan.seedling.pdf.compare'));
        $component = Livewire::test(SeedlingCompare::class)->call('compare')->assertSet('differenceCount', 0)
            ->assertSee('下載比對結果 Excel')->assertDontSee('PDF');
        $component->call('downloadExcel')->assertFileDownloaded();
    }

    public function test_shared_pagination_expiration_and_scope_are_enforced(): void
    {
        $db = DB::connection('mysql3');
        for ($index = 1; $index <= 105; $index++) {
            $db->table('slroll1')->insert(['year' => 2026, 'month' => 12, 'date' => '2026-12-01', 'trap' => 9, 'plot' => 2, 'tag' => 'R'.$index]);
        }
        $component = Livewire::test(SeedlingCompare::class)->call('compare')->assertSet('differenceCount', 105)
            ->assertCount('rows', 100)->call('nextPage')->assertSet('page', 2)->assertCount('rows', 5)
            ->call('nextPage')->assertSet('page', 2)->call('previousPage')->assertSet('page', 1);
        $component->call('downloadExcel')->assertFileDownloaded();
        $download = $component->effects['download'];
        $path = tempnam(sys_get_temp_dir(), 'comparison-test-');
        try {
            file_put_contents($path, base64_decode($download['content']));
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
            $this->assertSame(106, substr_count($xml, '<row '));
            $this->assertStringContainsString('R105', $xml);
        } finally {
            unlink($path);
        }
        session()->forget($component->get('resultKey'));
        $component->call('nextPage')->assertSet('hasCompared', false)->assertSee('比對結果已失效');
        $component->call('downloadExcel')->assertNoFileDownloaded()->assertSee('目前沒有有效的比對結果');
        $downloadComponent = Livewire::test(SeedlingCompare::class);
        $this->loginAs(false);
        $component->call('compare')->assertForbidden();
        $downloadComponent->call('downloadExcel')->assertForbidden();
        Livewire::test(SeedlingCompare::class)->assertForbidden();
    }
}
