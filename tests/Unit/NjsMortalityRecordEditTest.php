<?php

use App\Http\Livewire\Nanjenshan\MortalityRecordEdit;
use App\Models\User;
use App\Services\NjsMortality\RecordEditService;
use App\Services\NjsMortality\RecordIssueDetector;
use App\Services\NjsMortality\ReviewListService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['database.connections.njs_mortality' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
    DB::purge('njs_mortality');
    foreach (['2026_12_23_000001_create_njs_mortality_tables', '2026_12_29_000002_create_njs_mortality_edit_tables'] as $migration) {
        (require database_path("migrations/{$migration}.php"))->up();
    }
});

afterEach(fn () => DB::purge('njs_mortality'));

const NJS_ALIVE = ['whole_status' => 'A', 'branch_status' => 'A', 'living_length' => 5, 'stem_form' => 'S', 'leaning' => 0,
    'branch_crown' => 90, 'leaf_crown' => 80, 'direct_light' => 10, 'climber_type' => 'N', 'climber_cover' => 0];

/** 建立一株；stems 為 分枝 → 年度 → 與存活預設值不同的欄位。回傳 tree id。 */
function njsEditTree(string $tag, array $stems, string $plot = 'Lan'): int
{
    $db = DB::connection('njs_mortality');
    $treeId = $db->table('trees')->insertGetId(['plot_id' => $db->table('plots')->where('code', $plot)->value('id'), 'tag' => $tag]);
    foreach ($stems as $branch => $records) {
        $stemId = $db->table('stems')->insertGetId(['tree_id' => $treeId, 'branch_no' => $branch, 'dbh' => 10.5]);
        foreach ($records as $year => $values) {
            $db->table('stem_records')->insert($values + NJS_ALIVE + ['stem_id' => $stemId, 'survey_year' => $year]);
        }
    }

    return $treeId;
}

function njsDead(string $status, string $whole = 'A', array $values = []): array
{
    return $values + ['branch_status' => $status, 'whole_status' => $whole] + array_fill_keys(array_keys(NJS_ALIVE), null);
}

/** 修改 [分枝, 年度, 欄位, 值] 後儲存。 */
function njsEditSave(int $treeId, array $edits, bool $confirmed = true): array
{
    $service = app(RecordEditService::class);
    $original = $rows = $service->rows($treeId);
    foreach ($edits as [$branch, $year, $field, $value]) {
        foreach ($rows as $i => $row) {
            if ($row['branch_no'] === $branch && $row['survey_year'] === $year) {
                $rows[$i][$field] = $value;
            }
        }
    }

    return $service->save($treeId, $rows, RecordEditService::version($original), 'tag', $confirmed, 7);
}

function njsStatuses(int $treeId, string $field): array
{
    $out = [];
    foreach (app(RecordEditService::class)->rows($treeId) as $row) {
        $out["{$row['branch_no']}|{$row['survey_year']}"] = $row[$field];
    }

    return $out;
}

it('builds the review list once from detected issues', function () {
    njsEditTree('1', [0 => [2025 => ['break_height' => 0], 2026 => ['leaf_crown' => 95, 'climber_cover' => 20]]]);
    njsEditTree('2', [0 => [2026 => njsDead('D1')], 1 => [2026 => njsDead('M1')]]);
    njsEditTree('3', [0 => [2026 => njsDead('D1', 'A', ['note' => '基部有葉；A＜1'])]]);
    njsEditTree('4', [0 => [2026 => njsDead('D1', 'D1', ['branch_crown' => 0, 'leaf_crown' => 50])]]);
    njsEditTree('5', [0 => [2026 => ['stem_form' => 'B'], 2025 => ['stem_form' => null, 'leaning' => null]]], 'NanI');
    $db = DB::connection('njs_mortality');
    $db->table('cleaning_changes')->insert(['plot_code' => 'NanI', 'survey_year' => 2026, 'tag' => '5', 'branch_no' => 0, 'field' => 'break_height',
        'old_value' => '4.5/6', 'change_type' => 'rule', 'code' => 'invalid_to_note']);

    $reviews = app(ReviewListService::class);
    $reviews->ensureBuilt();
    $count = $db->table('review_items')->count();
    $reviews->ensureBuilt();
    expect($db->table('review_items')->count())->toBe($count);

    $issues = $db->table('review_items as i')->join('stem_records as r', 'r.id', '=', 'i.stem_record_id')->join('stems as s', 's.id', '=', 'r.stem_id')
        ->join('trees as t', 't.id', '=', 's.tree_id')->get()->map(fn ($i) => "{$i->tag}-{$i->branch_no}|{$i->survey_year}|{$i->issue}")->sort()->values()->all();
    expect($issues)->toBe([
        '1-0|2025|s_break_zero', '1-0|2026|climber_mismatch', '1-0|2026|leaf_over_branch', '2-0|2026|whole_alive_all_dead',
        '5-0|2025|missing_observation', '5-0|2025|stem_form_invalid', '5-0|2026|form_break_mismatch', '5-0|2026|invalid_value',
    ]);
    expect($db->table('review_items')->where('issue', 'invalid_value')->value('detail'))->toBe('主軸斷點離樹基距離原記 4.5/6');
    expect($reviews->progress()[2026])->toBe(['items' => 5, 'pending' => 5, 'tags' => 3]);
});

it('lists rows filled with data of another year for confirmation', function () {
    $tree = njsEditTree('1', [0 => [2022 => [], 2023 => []], 1 => [2023 => []], 2 => [2022 => []]]);
    $db = DB::connection('njs_mortality');
    $change = ['plot_code' => 'Lan', 'survey_year' => 2022, 'tag' => '1', 'change_type' => 'rule'];
    foreach ([
        [0, 'branch_status', 'revival', 'M4', '依 2023 年存活改為 A'], [0, 'living_length', 'revival_fill', null, '以 2023 年觀察值補值'],
        [0, 'crown_vine_cover', 'revival_fill', null, '以 2023 年觀察值補值'], [2, 'whole_status', 'revival', 'D1', '依 2023 年存活改為 A'],
    ] as [$branch, $field, $code, $old, $reason]) {
        $db->table('cleaning_changes')->insert($change + ['branch_no' => $branch, 'field' => $field, 'code' => $code, 'old_value' => $old, 'reason' => $reason]);
    }
    $db->table('cleaning_changes')->insert(['survey_year' => 2023, 'branch_no' => 1, 'field' => 'row', 'code' => 'xlsx_insert', 'change_type' => 'case'] + $change);

    app(ReviewListService::class)->ensureBuilt();
    $items = $db->table('review_items')->where('issue', RecordIssueDetector::FILLED)->orderBy('id')->get();
    expect($items->pluck('detail')->all())->toBe(['原分枝存活狀態記 M4，以 2023 年資料補', '原始檔沒有這一列，參考前後年度補上'])
        ->and($items[0]->fields)->toBe('branch_status,living_length');

    $this->actingAs((new User)->forceFill(['id' => 5, 'is_admin' => 1]));
    Livewire::test(MortalityRecordEdit::class)->set('filterYear', '')->call('openHistorical')->assertSet('treeId', $tree)
        ->assertSee('分枝存活狀態：A（原分枝存活狀態記 M4，以 2023 年資料補）')->assertDontSee('（已排除）');
});

it('lists stems that were broken in another year first for S with zero break height', function () {
    njsEditTree('1', [0 => [2022 => ['break_height' => 0], 2023 => []]]);
    njsEditTree('2', [0 => [2022 => ['break_height' => 0], 2023 => ['stem_form' => 'B', 'break_height' => 2]]], 'NanI');
    $reviews = app(ReviewListService::class);
    $reviews->ensureBuilt();

    expect(array_column($reviews->tags(), 'label'))->toBe(['Lan 1', 'NanI 2'])
        ->and(array_column($reviews->tags('', '2022', RecordIssueDetector::S_BREAK_ZERO), 'label'))->toBe(['NanI 2', 'Lan 1'])
        ->and($reviews->tags('Lan', '2023'))->toBe([]);
});

it('recalculates counts and whole status and asks before cascading', function () {
    $tree = njsEditTree('1', [0 => [2024 => [], 2025 => njsDead('D1', 'D1'), 2026 => njsDead('M2', 'M2')]]);

    $edits = [[0, 2024, 'branch_status', 'd'], [0, 2024, 'whole_status', 'd']];
    $result = njsEditSave($tree, $edits, false);
    expect($result['ok'])->toBeFalse()->and($result['cascades'])->toContain('2025 年分枝 0：整株存活狀態 D1 → D2', '2025 年分枝 0：分枝存活狀態 D1 → D2');
    expect(njsStatuses($tree, 'branch_status')['0|2024'])->toBe('A');

    expect(njsEditSave($tree, $edits)['ok'])->toBeTrue();
    expect(njsStatuses($tree, 'branch_status'))->toBe(['0|2024' => 'D1', '0|2025' => 'D2', '0|2026' => 'M3'])
        ->and(njsStatuses($tree, 'whole_status'))->toBe(['0|2024' => 'D1', '0|2025' => 'D2', '0|2026' => 'M3']);

    $changes = DB::connection('njs_mortality')->table('record_changes')->get();
    expect($changes)->toHaveCount(6)->and($changes->where('is_auto', 0))->toHaveCount(2)
        ->and($changes->firstWhere('is_auto', 0)->new_value)->toBe('D1')
        ->and((int) $changes[0]->changed_by)->toBe(7);
});

it('keeps whole status alive with the A<1 mark and applies a whole status edit to every branch', function () {
    $tree = njsEditTree('1', [0 => [2026 => njsDead('D1')], 1 => [2026 => njsDead('M1')]]);
    app(ReviewListService::class)->ensureBuilt();

    // 只改其他欄位時，不自動改動待判斷的整株狀態
    expect(njsEditSave($tree, [[1, 2026, 'note', '找不到']])['ok'])->toBeTrue();
    expect(array_unique(njsStatuses($tree, 'whole_status')))->toBe(['0|2026' => 'A']);

    expect(njsEditSave($tree, [[0, 2026, 'note', '基部有葉；A<1']])['ok'])->toBeTrue();
    $blocked = njsEditSave($tree, [[0, 2026, 'whole_status', 'D']]);
    expect($blocked['ok'])->toBeFalse()->and($blocked['errors'][0])->toMatchArray(['row' => 0, 'field' => 'whole_status']);

    expect(njsEditSave($tree, [[0, 2026, 'note', '無存活部分'], [0, 2026, 'whole_status', 'D']])['ok'])->toBeTrue();
    expect(njsStatuses($tree, 'whole_status'))->toBe(['0|2026' => 'D1', '1|2026' => 'D1']);
    expect(njsEditSave($tree, [[0, 2026, 'whole_status', 'M']])['ok'])->toBeTrue();
});

it('treats D and M as the same and lists only a dead whole status with a living branch', function () {
    $allMissing = njsEditTree('1', [0 => [2026 => njsDead('M1', 'D1')], 1 => [2026 => njsDead('M1', 'D1')]]);
    $someDead = njsEditTree('2', [0 => [2026 => njsDead('M1', 'M1')], 1 => [2026 => njsDead('D5', 'M1')]]);
    $alive = njsEditTree('3', [0 => [2026 => njsDead('D1', 'D1')], 1 => [2026 => ['whole_status' => 'D1']]]);
    app(ReviewListService::class)->ensureBuilt();
    expect(DB::connection('njs_mortality')->table('review_items')->pluck('issue')->all())->toBe(['whole_branch_mismatch']);

    foreach ([[$allMissing, 'M'], [$allMissing, 'D'], [$someDead, 'D'], [$someDead, 'M']] as [$tree, $status]) {
        expect(njsEditSave($tree, [[0, 2026, 'whole_status', $status]])['ok'])->toBeTrue();
        expect(array_values(njsStatuses($tree, 'whole_status')))->toBe(["{$status}1", "{$status}1"]);
    }

    $ids = array_column(app(RecordEditService::class)->rows($alive), 'id');
    $this->actingAs((new User)->forceFill(['id' => 5, 'is_admin' => 1]));
    Livewire::test(MortalityRecordEdit::class)->call('openHistorical')->assertSee('整株 D1；分枝 1 為 A')
        ->assertDispatched('njs-mortality-edit-flags', flags: [$ids[0] => ['whole_status'], $ids[1] => ['branch_status']]);
});

it('leaves the whole status to the user when no branch is alive', function () {
    $alive = njsEditTree('1', [0 => [2026 => []], 1 => [2026 => njsDead('M1')]]);
    $dead = njsEditTree('2', [0 => [2026 => njsDead('D1', 'D1')], 1 => [2026 => njsDead('M1', 'D1')]]);
    app(ReviewListService::class)->ensureBuilt();
    $missing = [[0, 2026, 'branch_status', 'M']];

    expect(njsEditSave($alive, $missing)['ok'])->toBeTrue();
    expect(njsStatuses($alive, 'whole_status'))->toBe(['0|2026' => 'A', '1|2026' => 'A']);
    $dying = njsEditTree('3', [0 => [2026 => []]]);
    expect(njsEditSave($dying, [[0, 2026, 'branch_status', 'D']])['ok'])->toBeTrue();
    expect(njsStatuses($dying, 'whole_status'))->toBe(['0|2026' => 'A']);
    expect(njsEditSave($dead, $missing)['ok'])->toBeTrue();
    expect(njsStatuses($dead, 'whole_status'))->toBe(['0|2026' => 'D1', '1|2026' => 'D1']);
    expect(DB::connection('njs_mortality')->table('review_items')->whereIn('issue', ['whole_alive_all_dead', 'whole_branch_mismatch'])->pluck('issue')->sort()->values()->all())
        ->toBe(['whole_alive_all_dead', 'whole_alive_all_dead']);
});

it('validates edited cells only, rejects stale versions and other trees', function () {
    $tree = njsEditTree('1', [0 => [2025 => ['stem_form' => 'X'], 2026 => []]]);
    $other = njsEditTree('2', [0 => [2026 => []]]);

    $result = njsEditSave($tree, [[0, 2026, 'living_length', '2.555'], [0, 2026, 'stem_form', 'Q'], [0, 2026, 'leaf_crown', '120']]);
    expect(array_column($result['errors'], 'field'))->toBe(['living_length', 'stem_form', 'leaf_crown'])->and($result['errors'][0]['row'])->toBe(1);
    expect(njsEditSave($tree, [[0, 2026, 'living_length', '2.50'], [0, 2026, 'break_height', 'N'], [0, 2026, 'climber_type', 'l/v']]))
        ->toMatchArray(['ok' => true, 'changed' => 2]);
    expect(app(RecordEditService::class)->rows($tree)[1])->toMatchArray(['living_length' => '2.5', 'climber_type' => 'L/V']);
    expect(njsEditSave($tree, [])['changed'])->toBe(0);

    // 纏繞植物類別：選單所列組合都可存，重複或其他寫法擋下
    foreach (RecordIssueDetector::CLIMBER_TYPES as $type) {
        expect(njsEditSave($tree, [[0, 2026, 'climber_type', $type]])['ok'])->toBeTrue();
    }
    foreach (['L/L', 'LV', 'N/L', '/V'] as $type) {
        expect(njsEditSave($tree, [[0, 2026, 'climber_type', $type]])['errors'][0]['field'])->toBe('climber_type');
    }
    expect(RecordIssueDetector::CLIMBER_TYPES)->toHaveCount(16)->and(array_unique(RecordIssueDetector::CLIMBER_TYPES))->toHaveCount(16);

    $service = app(RecordEditService::class);
    expect($service->save($tree, $service->rows($tree), 'stale', 'tag', true, 1)['message'])->toContain('已被其他人修改');
    expect($service->save($tree, $service->rows($other), RecordEditService::version($service->rows($tree)), 'tag', true, 1)['ok'])->toBeFalse();
});

it('adds new issues after a save and reopens a completed one that comes back', function () {
    $tree = njsEditTree('1', [0 => [2026 => ['break_height' => 0]]]);
    $reviews = app(ReviewListService::class);
    $reviews->ensureBuilt();
    $reviews->setCompleted($tree, $reviews->itemsOfTree($tree)[0]['id'], true, 1);

    njsEditSave($tree, [[0, 2026, 'leaf_crown', '95']]);
    expect(array_map(fn ($i) => [$i['issue'], $i['completed_at'] !== null], $reviews->itemsOfTree($tree)))->toBe([['s_break_zero', true], ['leaf_over_branch', false]]);

    njsEditSave($tree, [[0, 2026, 'break_height', '']]);
    njsEditSave($tree, [[0, 2026, 'break_height', '0']]);
    expect($reviews->itemsOfTree($tree)[0]['completed_at'])->toBeNull();
});

it('walks the pending tags and saves through the page for administrators only', function () {
    $first = njsEditTree('1', [0 => [2026 => ['break_height' => 0]]]);
    $second = njsEditTree('2', [0 => [2026 => ['leaf_crown' => 95]]]);
    $this->actingAs((new User)->forceFill(['id' => 5, 'is_admin' => 0]));
    Livewire::test(MortalityRecordEdit::class)->assertForbidden();

    $this->actingAs((new User)->forceFill(['id' => 5, 'is_admin' => 1]));
    $page = Livewire::test(MortalityRecordEdit::class)->assertSee('尚有 2 項未完成')
        ->call('openHistorical')->assertSet('treeId', $first)->assertDispatched('data-entry-grid-data')
        ->assertSee('主軸形態 S 的斷點記 0');
    $item = app(ReviewListService::class)->itemsOfTree($first)[0]['id'];
    $page->call('toggleItem', $item, true)->call('nextUnfinished')->assertSet('treeId', $second);

    $rows = app(RecordEditService::class)->rows($second);
    $rows[0]['leaf_crown'] = '60';
    $page->call('saveRows', $rows)->assertDispatched('data-entry-save-result', ok: true)->assertSee('（已排除）');
    expect((int) DB::connection('njs_mortality')->table('stem_records')->where('id', $rows[0]['id'])->value('updated_by'))->toBe(5);

    $page->set('searchTag', '999')->call('openTag')->assertSet('treeId', null)->assertSee('查無編號 999');
    $page->set('searchTag', '1')->call('openTag')->assertSet('treeId', $first);
});
