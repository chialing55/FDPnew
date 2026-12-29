<?php

use App\Http\Livewire\Nanjenshan\MortalityDataviewer;
use App\Services\NjsMortality\CleaningSummary;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['database.connections.njs_mortality' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
    DB::purge('njs_mortality');
    (require database_path('migrations/2026_12_23_000001_create_njs_mortality_tables.php'))->up();
    (require database_path('migrations/2026_12_29_000002_create_njs_mortality_edit_tables.php'))->up();
});

afterEach(fn () => DB::purge('njs_mortality'));

/** 建立一個分枝與其年度記錄；records 為年度 → 欄位。 */
function njsViewerStem(string $plot, string $tag, int $branch, array $records, array $tree = []): void
{
    $db = DB::connection('njs_mortality');
    $plotId = $db->table('plots')->where('code', $plot)->value('id');
    $treeId = $db->table('trees')->where(['plot_id' => $plotId, 'tag' => $tag])->value('id')
        ?? $db->table('trees')->insertGetId($tree + ['plot_id' => $plotId, 'tag' => $tag, 'x1' => 1, 'species_name' => '白桕']);
    $stemId = $db->table('stems')->insertGetId(['tree_id' => $treeId, 'branch_no' => $branch, 'dbh' => 10.5]);
    foreach ($records as $year => $values) {
        $db->table('stem_records')->insert($values + ['stem_id' => $stemId, 'survey_year' => $year, 'whole_status' => 'A', 'branch_status' => 'A']);
    }
}

function njsViewerRows($viewer): array
{
    return array_map(fn (array $r): string => "{$r['tag']}-{$r['branch_no']}|{$r['year']}", $viewer->viewData('rows'));
}

it('separates plots into tabs and filters by year, tag prefix, species, coordinates and status', function () {
    njsViewerStem('Lan', '100', 0, [2025 => [], 2026 => ['branch_status' => 'D1']]);
    njsViewerStem('Lan', '1001', 0, [2025 => ['branch_status' => 'D2'], 2026 => []], ['x1' => 7, 'species_name' => '江某']);
    njsViewerStem('NanI', '100', 0, [2026 => []], ['species_name' => '茄苳']);

    $viewer = Livewire::test(MortalityDataviewer::class);
    expect($viewer->viewData('total'))->toBe(4)
        ->and($viewer->viewData('plots'))->toBe(['Lan' => '欖仁溪', 'NanI' => '南仁山樣區 I']);

    expect(njsViewerRows($viewer->set('filters.year', '2026')->call('search')))->toBe(['100-0|2026', '1001-0|2026']);
    expect(njsViewerRows($viewer->set('filters.tag', '1001')->call('search')))->toBe(['1001-0|2026']);
    expect(njsViewerRows($viewer->set('filters.year', 'all')->set('filters.tag', '')->set('filters.species', '江')->call('search')))->toBe(['1001-0|2025', '1001-0|2026']);
    expect(njsViewerRows($viewer->set('filters.species', '')->set('filters.x1', '7')->call('search')))->toBe(['1001-0|2025', '1001-0|2026']);
    expect(njsViewerRows($viewer->set('filters.x1', 'all')->set('filters.branch_status', 'D')->call('search')))->toBe(['100-0|2026', '1001-0|2025']);
    expect(njsViewerRows($viewer->set('filters.branch_status', 'D2')->call('search')))->toBe(['1001-0|2025']);

    // 切換樣區清除前一樣區的條件
    $viewer->call('switchPlot', 'NanI')->assertSet('filters.branch_status', 'all');
    expect(njsViewerRows($viewer))->toBe(['100-0|2026']);
    $viewer->call('switchPlot', 'other')->assertSet('plot', 'NanI');
});

it('shows every branch and year of exactly one tag and returns to the filtered list', function () {
    njsViewerStem('Lan', '100', 1, [2025 => [], 2026 => []]);
    njsViewerStem('Lan', '100', 0, [2025 => [], 2026 => []]);
    njsViewerStem('Lan', '1001', 0, [2026 => []]);

    $viewer = Livewire::test(MortalityDataviewer::class)->set('filters.year', '2026')->call('search')->call('showTag', '100');
    expect(njsViewerRows($viewer))->toBe(['100-0|2025', '100-0|2026', '100-1|2025', '100-1|2026']);
    expect(njsViewerRows($viewer->call('sortBy', 'year')))->toBe(['100-0|2025', '100-1|2025', '100-0|2026', '100-1|2026']);
    $viewer->assertSee('編號 100')->assertDontSee('調查者')->assertDontSee('POM19')->assertDontSee('紀錄者')->assertDontSee('拍照者')->call('showList');
    expect(njsViewerRows($viewer))->toBe(['100-0|2026', '100-1|2026', '1001-0|2026']);
});

it('pages, sorts by whitelisted fields and formats values', function () {
    for ($i = 1; $i <= 52; $i++) {
        njsViewerStem('Lan', sprintf('%03d', $i), 0, [2026 => ['living_length' => $i === 52 ? 1.35 : 4.5, 'stem_form' => $i === 52 ? 'B' : 'S', 'break_height' => $i === 52 ? 0 : null]]);
    }

    $viewer = Livewire::test(MortalityDataviewer::class);
    expect($viewer->viewData('rows'))->toHaveCount(50)->and($viewer->viewData('totalPages'))->toBe(2);
    expect($viewer->viewData('rows')[0])->toMatchArray(['living_length' => '4.5', 'break_height' => 'N', 'dbh' => '10.5']);
    expect($viewer->call('goToPage', 99)->viewData('rows'))->toHaveCount(2);

    $viewer->call('sortBy', 'living_length');
    expect($viewer->viewData('rows')[0])->toMatchArray(['tag' => '052', 'living_length' => '1.35', 'break_height' => '0']);
    $viewer->call('sortBy', 'r.id; drop')->assertSet('sortField', 'living_length');

    $viewer->set('numericValues.living_length', '2')->set('numericOperators.living_length', '<')->call('search');
    expect($viewer->viewData('total'))->toBe(1);
    $viewer->set('filters.tag', 'zzz')->call('search')->assertSee('目前沒有符合條件的資料。');
});

it('summarises cleaning counts with deleted and inserted rows', function () {
    $db = DB::connection('njs_mortality');
    $rawId = $db->table('raw_nani_2022')->insertGetId(['source_row' => 1, 'tag' => '53145', 'b' => '2', 'name' => '島榕', 'whole_status' => 'A', 'note' => '支柱根']);
    $db->table('raw_lan_2025')->insert(['source_row' => 1, 'tag' => '1', 'b' => '0', 'note' => '0']);
    $cleanedId = $db->table('cleaned_rows')->insertGetId(['plot_code' => 'NanI', 'survey_year' => 2023, 'tag' => '96122', 'branch_no' => 0, 'species_name' => '石朴', 'branch_status' => 'D2', 'note' => '見綁標無牌']);
    $change = ['plot_code' => 'NanI', 'survey_year' => 2023, 'tag' => '96122', 'branch_no' => 0];
    $db->table('cleaning_changes')->insert($change + ['cleaned_row_id' => $cleanedId, 'field' => 'row', 'change_type' => 'case', 'code' => 'xlsx_insert']);
    $db->table('cleaning_changes')->insert(['raw_table' => 'raw_nani_2022', 'raw_id' => $rawId, 'plot_code' => 'NanI', 'survey_year' => 2022, 'tag' => '53145', 'branch_no' => 2, 'field' => 'row', 'change_type' => 'case', 'code' => 'xlsx_delete']);
    foreach (['leaning', 'fungi'] as $field) {
        $db->table('cleaning_changes')->insert($change + ['cleaned_row_id' => $cleanedId, 'field' => $field, 'change_type' => 'rule', 'code' => 'dead_obs_zero']);
    }
    $db->table('cleaning_changes')->insert($change + ['cleaned_row_id' => $cleanedId, 'field' => 'note', 'change_type' => 'rule', 'code' => 'new_rule']);
    $db->table('cleaning_changes')->insert($change + ['cleaned_row_id' => $cleanedId, 'field' => 'climber_type', 'old_value' => null, 'new_value' => 'N', 'change_type' => 'case', 'code' => 'confirmed']);

    $summary = app(CleaningSummary::class)->build();
    $rules = array_column($summary['rules'], null, 'code');
    expect($rules['dead_obs_zero'])->toMatchArray(['rows' => ['Lan' => 0, 'NanI' => 1], 'cells' => 2])
        ->and($rules['revival']['cells'])->toBe(0)
        ->and($rules)->toHaveKey('new_rule')
        ->and($summary['note_zero'])->toBe(['Lan' => 1, 'NanI' => 0])
        ->and($summary['confirmed'])->toHaveCount(1)
        ->and($summary['confirmed'][0])->toMatchArray(['field' => '纏繞植物類別', 'old' => '空白', 'new' => 'N'])
        ->and($summary['deleted'])->toHaveCount(1)
        ->and($summary['deleted'][0])->toMatchArray(['stem' => '53145-2', 'year' => 2022, 'species' => '島榕', 'note' => '支柱根', 'reason' => '支柱根，不是分枝'])
        ->and($summary['inserted'][0])->toMatchArray(['stem' => '96122-0', 'branch' => 'D2', 'note' => '見綁標無牌'])
        ->and($summary['inserted'][0]['reason'])->toContain('2023 年原始檔沒有此編號')
        ->and($summary['inserted'][0]['method'])->toContain('狀態補為 D2');
});

it('shows the entry notes under the entry tab', function () {
    $this->view('pages.nanjenshan.mortality.entry-note')
        ->assertSee('南仁山樹木健康資料輸入注意事項')
        ->assertSee('整株與分枝的 D、M 不必一致')
        ->assertSee('A&lt;1', false);
    expect(file_get_contents(resource_path('views/pages/nanjenshan/mortality/workspace.blade.php')))
        ->toContain("'label' => '輸入注意事項'", 'pages.nanjenshan.mortality.entry-note');
});

it('limits the cleaning page to administrators and the viewer to project members', function () {
    $routes = app('router')->getRoutes();
    expect($routes->getByName('admin.nanjenshan.mortality.cleaning')->gatherMiddleware())->toContain('admin', 'scope:nanjenshan,mortality')
        ->and($routes->getByName('admin.nanjenshan.mortality.viewer')->gatherMiddleware())->toContain('scope:nanjenshan,mortality');
});
