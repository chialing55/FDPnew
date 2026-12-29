<?php

use App\Services\NjsMortality\HistoricalDataCleaner;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

function njsRow(int $year, string $tag, string $b, array $values = []): array
{
    static $id = 0;

    return [
        'raw_table' => "raw_lan_{$year}",
        'raw_id' => ++$id,
        'values' => $values + ['tag' => $tag, 'b' => $b, 'whole_status' => 'A', 'branch_status' => 'A'],
    ];
}

function njsClean(array $rows, array $cases = []): array
{
    $byYear = [];
    foreach ($rows as $row) {
        $byYear[(int) substr($row['raw_table'], -4)][] = $row;
    }
    $result = (new HistoricalDataCleaner)->clean('Lan', $byYear, $cases);
    $out = [];
    foreach ($result['rows'] as $row) {
        $v = $row['values'];
        $out["{$v['survey_year']}|{$v['tag']}-{$v['branch_no']}"] = $row;
    }

    return ['rows' => $out, 'deleted' => $result['deleted']];
}

it('revives earlier dead records, fills observations and recounts statuses', function () {
    $result = njsClean([
        njsRow(2022, '1', '0', ['branch_status' => 'D', 'whole_status' => 'D', 'branch_crown' => '0']),
        njsRow(2023, '1', '0', ['branch_status' => 'D2', 'whole_status' => 'D2']),
        njsRow(2024, '1', '0', ['branch_crown' => '80', 'living_length' => '4.0']),
        njsRow(2025, '1', '0', ['branch_status' => 'D', 'whole_status' => 'D']),
        njsRow(2026, '1', '0', ['branch_status' => 'M', 'whole_status' => 'M']),
    ])['rows'];

    expect($result['2022|1-0']['values'])->toMatchArray([
        'branch_status' => 'A', 'whole_status' => 'A', 'branch_crown' => '80', 'living_length' => '4',
    ]);
    expect($result['2022|1-0']['values']['note'])->toContain('原分枝存活狀態記 D，依 2024 年存活改為 A');
    expect($result['2025|1-0']['values']['branch_status'])->toBe('D1');
    expect($result['2026|1-0']['values']['branch_status'])->toBe('M2');
    expect(collect($result['2022|1-0']['changes'])->pluck('code')->unique()->values()->all())
        ->toContain('revival', 'revival_fill');
});

it('unifies whole status by branches of the same tag', function () {
    $result = njsClean([
        njsRow(2024, '2', '0', ['whole_status' => 'D1', 'branch_status' => 'D1']),
        njsRow(2024, '2', '1', ['whole_status' => 'D1', 'branch_status' => 'A']),
        njsRow(2024, '3', '0', ['whole_status' => 'D1', 'branch_status' => 'M1']),
        njsRow(2024, '3', '1', ['whole_status' => 'M1', 'branch_status' => 'M1']),
    ])['rows'];

    expect($result['2024|2-0']['values']['whole_status'])->toBe('A');
    expect($result['2024|2-1']['values']['whole_status'])->toBe('A');
    expect($result['2024|3-0']['values']['whole_status'])->toBe('M1');
    expect($result['2024|3-1']['values']['whole_status'])->toBe('M1');
});

it('applies format rules for stem form, fungi, 2022 crown vine and dead branches', function () {
    $result = njsClean([
        njsRow(2022, '4', '0', ['stem_form' => 'B->S', 'fungi' => '5', 'crown_vine' => '30', 'note' => '舊備註']),
        njsRow(2023, '4', '0', ['stem_form' => 'U', 'break_height' => '0', 'leaning' => '10']),
        njsRow(2024, '4', '0', ['stem_form' => 'P', 'leaning' => '20', 'break_height' => 'N']),
        njsRow(2025, '4', '0', ['branch_status' => 'D', 'whole_status' => 'A', 'branch_crown' => '0', 'leaf_crown' => '30']),
        njsRow(2026, '4', '0', ['branch_status' => 'D', 'whole_status' => 'A', 'insect' => '10', 'climber' => '0', 'climber_cover' => '0']),
    ])['rows'];

    expect($result['2022|4-0']['values'])->toMatchArray([
        'stem_form' => 'S', 'fungi' => '1', 'crown_vine_cover' => null, 'note' => '舊備註；原主軸形態記 B->S',
    ]);
    expect($result['2023|4-0']['values']['break_height'])->toBeNull();
    expect($result['2024|4-0']['values'])->toMatchArray(['stem_form' => 'S', 'note' => '根露出']);
    expect($result['2025|4-0']['values'])->toMatchArray(['branch_crown' => null, 'leaf_crown' => '30']);
    expect($result['2026|4-0']['values'])->toMatchArray(['insect' => '1', 'climber_type' => null, 'branch_status' => 'D2']);
    expect($result['2026|4-0']['values']['note'])->toBe('原昆蟲感染有無記 10');
});

it('moves values that do not fit the column type into the note and converts ROC dates', function () {
    $result = njsClean([
        njsRow(2026, '5', '0', ['break_height' => '2.5/4', 'stem_form' => 'B', 'leaning' => 'N', 'survey_date' => '115/3/2']),
    ])['rows'];

    expect($result['2026|5-0']['values'])->toMatchArray([
        'break_height' => null, 'leaning' => null, 'survey_date' => '2026-03-02',
        'note' => '原主軸斷點離樹基距離記 2.5/4；原主軸偏斜記 N',
    ]);
});

it('keeps up to two decimals for living length and break height', function () {
    $result = njsClean([
        njsRow(2026, '5', '0', ['living_length' => '3.65', 'break_height' => '1.35', 'stem_form' => 'B']),
        njsRow(2026, '6', '0', ['living_length' => '4.50', 'break_height' => '1.355', 'stem_form' => 'B']),
    ])['rows'];

    expect($result['2026|5-0']['values'])->toMatchArray(['living_length' => '3.65', 'break_height' => '1.35', 'note' => null]);
    expect($result['2026|6-0']['values'])->toMatchArray([
        'living_length' => '4.5', 'break_height' => null, 'note' => '原主軸斷點離樹基距離記 1.355',
    ]);
});

it('treats a note of only 0 as empty', function () {
    $result = njsClean([
        njsRow(2025, '5', '0', ['note' => '0', 'stem_form' => 'B', 'break_height' => '2/3']),
        njsRow(2025, '6', '0', ['note' => '0']),
        njsRow(2025, '7', '0', ['note' => '0']),
        njsRow(2025, '8', '0', ['note' => '10']),
    ], [
        ['plot' => 'Lan', 'year' => 2025, 'tag' => '7', 'b' => '0', 'action' => 'set', 'field' => 'note',
            'old' => '0', 'value' => '以 2023 年資料補', 'code' => 'xlsx_observation'],
    ])['rows'];

    expect($result['2025|5-0']['values']['note'])->toBe('原主軸斷點離樹基距離記 2/3')
        ->and($result['2025|6-0']['values']['note'])->toBeNull()
        ->and($result['2025|7-0']['values']['note'])->toBe('以 2023 年資料補')
        ->and($result['2025|8-0']['values']['note'])->toBe('10');
});

it('shows stored lengths without trailing zeros', function () {
    $record = (new App\Models\NjsMortality\StemRecord)->setRawAttributes(['living_length' => '4.50', 'break_height' => '1.35']);

    expect((string) $record->living_length)->toBe('4.5')->and((string) $record->break_height)->toBe('1.35');
});

it('applies case corrections before rules and records them', function () {
    $result = njsClean([
        njsRow(2023, '6', '0', ['living_length' => '999']),
        njsRow(2023, '7', '0'),
    ], [
        ['plot' => 'Lan', 'year' => 2023, 'tag' => '6', 'b' => '0', 'action' => 'set', 'field' => 'living_length',
            'old' => '999', 'value' => '6.5', 'code' => 'xlsx_999'],
        ['plot' => 'Lan', 'year' => 2023, 'tag' => '7', 'b' => '0', 'action' => 'delete', 'code' => 'xlsx_delete'],
        ['plot' => 'Lan', 'year' => 2023, 'tag' => '8', 'b' => '0', 'action' => 'insert', 'code' => 'xlsx_insert',
            'values' => ['whole_status' => 'A', 'branch_status' => 'A', 'living_length' => '3']],
    ]);

    expect($result['rows']['2023|6-0']['values']['living_length'])->toBe('6.5');
    expect($result['rows'])->not->toHaveKey('2023|7-0');
    expect($result['rows']['2023|8-0']['values'])->toMatchArray(['raw_id' => null, 'living_length' => '3']);
    expect($result['deleted'][0])->toMatchArray(['tag' => '7', 'field' => 'row', 'change_type' => 'case']);
});

it('stops when a case correction no longer matches the raw data', function () {
    njsClean([njsRow(2023, '6', '0', ['living_length' => '5'])], [
        ['plot' => 'Lan', 'year' => 2023, 'tag' => '6', 'b' => '0', 'action' => 'set', 'field' => 'living_length',
            'old' => '999', 'value' => '6.5', 'code' => 'xlsx_999'],
    ]);
})->throws(ValidationException::class);
