<?php

use App\Support\DataComparison\ComparisonExcelExporter;

uses(Tests\TestCase::class);

function comparisonWorkbookSheet(array $columns, array $differences, int $eligible): SimpleXMLElement
{
    $response = app(ComparisonExcelExporter::class)->download('comparison', $columns, $differences, $eligible);
    expect($response->headers->get('Content-Type'))->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    ob_start();
    $response->sendContent();
    $content = ob_get_clean();
    $path = tempnam(sys_get_temp_dir(), 'comparison-xlsx-');
    try {
        file_put_contents($path, $content);
        $zip = new ZipArchive;
        expect($zip->open($path))->toBeTrue();
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $sheet = simplexml_load_string($xml);
        $sheet->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        return $sheet;
    } finally {
        unlink($path);
    }
}

it('exports configured tree coordinates and keeps identifiers and formula-like values as text', function () {
    $sheet = comparisonWorkbookSheet(config('data-comparison.tree.displayColumns'), [[
        'qx' => '0', 'qy' => '15', 'sqx' => '1', 'sqy' => '2', 'stemid' => '002311.10',
        'field' => 'Note', 'first' => '=1+1', 'second' => '<特殊修改> & 中文', 'message' => 'Note 資料不合',
    ]], 1);
    $values = array_map(fn ($cell) => (string) $cell->is->t, $sheet->xpath('//s:row[@r="2"]/s:c'));
    expect($values)->toBe(['(0, 15)', '(1, 2)', '002311.10', 'Note', '=1+1', '<特殊修改> & 中文', 'Note 資料不合']);
    foreach ($sheet->xpath('//s:c') as $cell) expect((string) $cell['t'])->toBe('inlineStr');
    expect($sheet->xpath('//s:f'))->toBe([]);
});

it('exports seedling display fields in the same order as the comparison table', function () {
    $sheet = comparisonWorkbookSheet(config('data-comparison.seedlingDisplayColumns'), [[
        'type' => '撿到環', 'trap' => '3', 'plot' => '1', 'tag' => '0001', 'field' => '',
        'first' => '', 'second' => '', 'message' => '第二次輸入缺資料',
    ]], 1);
    $headings = array_map(fn ($cell) => (string) $cell->is->t, $sheet->xpath('//s:row[@r="1"]/s:c'));
    expect($headings)->toBe(['資料類型', '樣站', '小樣區', 'Tag', '項目', '第一次輸入', '第二次輸入', '結果']);
    $values = array_map(fn ($cell) => (string) $cell->is->t, $sheet->xpath('//s:row[@r="2"]/s:c'));
    expect($values)->toBe(['撿到環', '3', '1', '0001', '輸入狀態', '', '', '第二次輸入缺資料']);
});

it('exports an explicit matching or empty result instead of an ambiguous blank workbook', function () {
    foreach ([1 => '兩次輸入資料皆相符。', 0 => '目前沒有可比對的資料。'] as $eligible => $message) {
        $sheet = comparisonWorkbookSheet(config('data-comparison.tree.displayColumns'), [], $eligible);
        expect((string) $sheet->xpath('//s:row[@r="2"]/s:c[last()]/s:is/s:t')[0])->toBe($message);
    }
});
