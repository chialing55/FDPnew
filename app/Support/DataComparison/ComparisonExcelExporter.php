<?php

namespace App\Support\DataComparison;

use App\Support\SimpleXlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ComparisonExcelExporter
{
    public function download(string $filename, array $displayColumns, array $differences, int $eligible): StreamedResponse
    {
        $headings = array_merge(array_column($displayColumns, 'label'), ['項目', '第一次輸入', '第二次輸入', '結果']);
        $rows = [];
        foreach ($differences as $difference) {
            $row = [];
            foreach ($displayColumns as $column) {
                $values = array_map(fn ($field) => (string) ($difference[$field] ?? ''), $column['fields']);
                $row[$column['label']] = ($column['format'] ?? '') === 'coordinates'
                    ? '(' . implode(', ', $values) . ')' : implode('、', $values);
            }
            $rows[] = $row + [
                '項目' => $difference['field'] ?: '輸入狀態',
                '第一次輸入' => $difference['first'], '第二次輸入' => $difference['second'],
                '結果' => $difference['message'],
            ];
        }
        if ($rows === []) {
            $rows[] = ['結果' => $eligible > 0 ? '兩次輸入資料皆相符。' : '目前沒有可比對的資料。'];
        }

        return SimpleXlsx::download($filename . '_' . now()->format('Ymd_His') . '.xlsx', $headings, $rows, '比對結果');
    }
}
