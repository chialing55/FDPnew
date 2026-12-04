<?php

namespace App\Services\Hapen;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TreeCsvImporter
{
    public const RAW_TABLES = ['fs2ha_base' => 'fs2ha_base_raw', 'fs2ha_survey1999' => 'fs2ha_survey1999_raw'];

    public const HEADERS = [
        'fs2ha_base' => ['tag', 'spcode', 'qx', 'qy', 'subquad', 'quadx', 'quady', 'plotx', 'ploty'],
        'fs2ha_splist' => ['spcode', 'common_name_c', 'taxon_id', 'name_id', 'simple_name', 'family', 'genus', 'epithet', 'subsp_var', 'family_c', 'genus_c'],
        'fs2ha_survey1999' => ['tag', 'stemid', 'branch', 'dbh', 'H', 'note'],
    ];

    public function parse(string $dataset, string $path): array
    {
        return $this->read($dataset, $path)['modified'];
    }

    private function read(string $dataset, string $path): array
    {
        if (! isset(self::HEADERS[$dataset])) {
            throw ValidationException::withMessages(['file' => '不支援的資料集。']);
        }
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages(['file' => '無法讀取 CSV。']);
        }
        try {
            $header = fgetcsv($stream);
            if (is_array($header)) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }
            if ($header !== self::HEADERS[$dataset]) {
                throw ValidationException::withMessages(['file' => 'CSV 欄位或順序不符：'.implode(', ', self::HEADERS[$dataset])]);
            }
            $rows = [];
            $rawRows = [];
            $line = 1;
            while (($values = fgetcsv($stream)) !== false) {
                $line++;
                if ($values === [null]) {
                    continue;
                }
                if (count($values) !== count($header)) {
                    $this->invalid($line, '欄位數量不符');
                }
                $rawRows[] = array_combine($header, $values) + ['source_row' => $line];
                $row = [];
                foreach ($header as $index => $column) {
                    $value = trim($values[$index]);
                    if (! mb_check_encoding($value, 'UTF-8')) {
                        $this->invalid($line, '請使用 UTF-8 編碼');
                    }
                    $value = $value === '' || $value === 'NA' ? null : $value;
                    $required = match ($dataset) {
                        'fs2ha_base' => ['qx', 'qy'],
                        'fs2ha_splist' => ['spcode'],
                        default => ['stemid', 'branch', 'dbh'],
                    };
                    if ($value === null && in_array($column, $required, true)) {
                        $this->invalid($line, "$column 不可空白");
                    }
                    if ($value !== null) {
                        $integers = $dataset === 'fs2ha_base' ? ['qx', 'qy'] : ($dataset === 'fs2ha_survey1999' ? ['branch', 'H'] : []);
                        $numbers = $dataset === 'fs2ha_base' ? ['quadx', 'quady', 'plotx', 'ploty'] : ($dataset === 'fs2ha_survey1999' ? ['dbh'] : []);
                        if (in_array($column, $integers, true) && (! ctype_digit($value) || (float) $value > 65535)) {
                            $this->invalid($line, "$column 必須為 0–65535 的整數");
                        }
                        if (in_array($column, $numbers, true) && (! is_numeric($value) || ! is_finite((float) $value))) {
                            $this->invalid($line, "$column 必須為有效數值");
                        }
                        $limit = match ($column) {
                            'tag' => 100, 'stemid' => 120, 'spcode' => 20, 'subquad' => 10,
                            'note' => 16000, default => 255,
                        };
                        if (mb_strlen($value) > $limit) {
                            $this->invalid($line, "$column 超過 $limit 字元");
                        }
                    }
                    $row[$column] = $value;
                }
                if ($dataset === 'fs2ha_base') {
                    $coordinates = ['A' => [2, 2], 'B' => [2, 1], 'C' => [1, 1], 'D' => [1, 2]];
                    if ($row['subquad'] !== null && ! isset($coordinates[$row['subquad']])) {
                        $this->invalid($line, 'subquad 必須為 A、B、C、D 或空值');
                    }
                    [$row['subqx'], $row['subqy']] = $coordinates[$row['subquad']] ?? [null, null];
                }
                $row = $this->applyConfirmedCorrections($dataset, $row);
                if (($row['tag'] ?? null) === 'NA2') {
                    if ($dataset === 'fs2ha_base') {
                        $row['subquad'] = 'A';
                        $row['subqx'] = 2;
                        $row['subqy'] = 2;
                    } elseif ($dataset === 'fs2ha_survey1999' && ! str_contains($row['note'] ?? '', '不確定在哪個小區')) {
                        $row['note'] = ($row['note'] ? $row['note'].'；' : '').'不確定在哪個小區';
                    }
                }
                if ($dataset === 'fs2ha_base' && $row['spcode'] === null) {
                    $row['spcode'] = 'UNKUNK';
                }
                $rows[] = $row;
            }
            if ($rows === []) {
                throw ValidationException::withMessages(['file' => 'CSV 沒有可匯入資料。']);
            }

            return ['raw' => $rawRows, 'modified' => $rows];
        } finally {
            fclose($stream);
        }
    }

    public function import(string $dataset, string $path, ?string $filename = null): int
    {
        $data = $this->read($dataset, $path);
        $rows = $data['modified'];
        $rawTable = self::RAW_TABLES[$dataset] ?? null;
        $rawRows = array_map(fn ($row) => $row + ['source_file' => $filename ?? basename($path)], $data['raw']);
        $connection = DB::connection('hapen_tree');
        // Serialize imports of the same dataset without relying on source identifiers.
        $lock = $connection->selectOne('SELECT GET_LOCK(?, 10) AS acquired', ['hapen_tree.'.$dataset]);
        if ((int) $lock->acquired !== 1) {
            throw ValidationException::withMessages(['file' => '另一個匯入正在執行，請稍後重試。']);
        }
        try {
            return $connection->transaction(function () use ($connection, $dataset, $rows, $rawTable, $rawRows): int {
                if ($connection->table($dataset)->exists() || ($rawTable !== null && $connection->table($rawTable)->exists())) {
                    throw ValidationException::withMessages(['file' => '此資料表已有資料，為避免重複匯入，本次未寫入。']);
                }
                if ($rawTable !== null) {
                    foreach (array_chunk($rawRows, 500) as $chunk) {
                        $connection->table($rawTable)->insert($chunk);
                    }
                }
                foreach (array_chunk($rows, 500) as $chunk) {
                    $connection->table($dataset)->insert($chunk);
                }

                return count($rows);
            });
        } finally {
            $connection->select('SELECT RELEASE_LOCK(?)', ['hapen_tree.'.$dataset]);
        }
    }

    private function invalid(int $line, string $message): never
    {
        throw ValidationException::withMessages(['file' => "CSV 第 {$line} 列：{$message}。"]);
    }

    private function applyConfirmedCorrections(string $dataset, array $row): array
    {
        if ($dataset === 'fs2ha_splist') {
            return $row;
        }
        if ($row['tag'] === '10963') {
            $correctBase = $dataset === 'fs2ha_base' && $row['spcode'] === 'PYRESH'
                && (int) $row['qx'] === 8 && (int) $row['qy'] === 0 && $row['subquad'] === 'B';
            $correctSurvey = $dataset === 'fs2ha_survey1999' && $row['stemid'] === '10963.0'
                && (int) $row['branch'] === 0 && (float) $row['dbh'] === 12.0;
            if ($correctBase || $correctSurvey) {
                $row['tag'] = '10963(10964)';
                if ($correctSurvey) {
                    $row['stemid'] = '10963(10964).0';
                }
            }
        }
        if ($row['tag'] !== null) {
            return $row;
        }

        // Confirmed by the user on 2026-12-02; preserve all other source values.
        if ($dataset === 'fs2ha_base') {
            $key = implode('|', [$row['spcode'], $row['qx'], $row['qy'], $row['subquad']]);
            $row['tag'] = match ($key) {
                'BLASCO|0|8|B' => 'NA1',
                '|0|1|' => 'NA2',
                'ENGERO|5|18|B' => 'NA3',
                default => null,
            };
        } elseif ($row['stemid'] === 'NA.0' && (int) $row['branch'] === 0) {
            $tag = match ((float) $row['dbh']) {
                2.2 => 'NA1',
                13.6 => 'NA2',
                4.0 => 'NA3',
                default => null,
            };
            if ($tag !== null) {
                $row['tag'] = $tag;
                $row['stemid'] = $tag.'.0';
            }
        }

        return $row;
    }
}
