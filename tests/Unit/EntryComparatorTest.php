<?php

use App\Support\DataComparison\EntryComparator;

it('pairs composite keys without collisions and uses declared comparison and display fields', function () {
    $definition = [
        'keyFields' => ['trap', 'plot'], 'compareColumns' => ['value' => '數值'],
        'displayColumns' => [['label' => '位置', 'fields' => ['trap', 'plot']]],
        'sortFields' => ['trap' => 'number'],
    ];
    $first = [['date' => '2026-12-01', 'trap' => '1', 'plot' => '23', 'value' => 1, 'id' => 9], ['date' => '2026-12-01', 'trap' => '12', 'plot' => '3', 'value' => 2]];
    $second = [['date' => '2026-12-01', 'trap' => '12', 'plot' => '3', 'value' => 3], ['date' => '2026-12-01', 'trap' => '1', 'plot' => '23', 'value' => '1.00', 'id' => 99]];
    $result = (new EntryComparator)->compare($first, $second, $definition);
    expect($result['eligible'])->toBe(2)->and($result['differences'])->toBe([
        ['trap' => '12', 'plot' => '3', 'field' => '數值', 'first' => '2', 'second' => '3', 'message' => '數值 資料不合'],
    ]);
});

it('reports duplicate and blank keys rather than silently overwriting or matching them', function () {
    $definition = ['keyFields' => ['tag'], 'compareColumns' => ['note' => 'Note'],
        'displayColumns' => [['label' => 'Tag', 'fields' => ['tag']]]];
    $first = [['date' => '2026-12-01', 'tag' => 'A', 'note' => 'one'], ['date' => '2026-12-01', 'tag' => 'A', 'note' => 'two'], ['date' => '2026-12-01', 'tag' => '']];
    $result = (new EntryComparator)->compare($first, [['date' => '2026-12-01', 'tag' => 'A', 'note' => 'two']], $definition);
    expect($result['differences'])->toHaveCount(2)
        ->and($result['differences'][0]['message'])->toContain('缺少配對欄位')
        ->and($result['differences'][1]['message'])->toContain('重複（2 筆）');
});

it('lets each study choose required fields and value normalization', function () {
    $definition = ['keyFields' => ['tag'], 'requiredFields' => ['date'], 'compareColumns' => ['note' => 'Note'],
        'displayColumns' => [['label' => 'Tag', 'fields' => ['tag']]]];
    $first = [['tag' => 'A', 'date' => '0000-00-00']];
    expect(fn () => (new EntryComparator)->compare($first, $first, $definition))
        ->toThrow(DomainException::class, '第一次、第二次輸入未完成（日期有缺），請檢查。');
    $first = [['tag' => 'A', 'date' => '2026-12-01', 'note' => ' 甲 ']];
    $second = [['tag' => 'A', 'date' => '2026-12-01', 'note' => '甲']];
    expect((new EntryComparator)->compare($first, $second, $definition)['differences'])->toBe([]);
    expect((new EntryComparator)->compare($first, $second, $definition + ['normalization' => 'legacy-loose'])['differences'])->toHaveCount(1);
});

it('preserves JSON types and array order while ignoring object key order', function () {
    $definition = ['keyFields' => ['tag'], 'compareColumns' => ['data' => '資料'],
        'displayColumns' => [['label' => 'Tag', 'fields' => ['tag']]]];
    $compare = fn ($a, $b) => (new EntryComparator)->compare([['date' => '2026-12-01', 'tag' => 'A', 'data' => $a]], [['date' => '2026-12-01', 'tag' => 'A', 'data' => $b]], $definition)['differences'];
    expect($compare('{"b":[],"a":{}}', '{"a":{},"b":[]}'))->toBe([]);
    expect($compare('{}', '[]'))->toHaveCount(1);
    expect($compare('[1,2]', '[2,1]'))->toHaveCount(1);
});

it('checks both dates across groups before field comparison without requiring study-specific rules', function () {
    foreach ([null, '', '   ', '0000-00-00'] as $date) {
        expect(fn () => (new EntryComparator)->assertDatesComplete([
            [[['date' => '2026-12-01']], [['date' => $date]]],
            [[['date' => $date]], []],
        ]))->toThrow(DomainException::class, '第一次、第二次輸入未完成（日期有缺），請檢查。');
    }
    (new EntryComparator)->assertDatesComplete([[[], []], [[['date' => '2026-12-01']], []]]);
    expect(true)->toBeTrue();
});
