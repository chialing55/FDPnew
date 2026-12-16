<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 福山種子雨 fulldata 資料修復（2026-12-16）：
 * 1. 刪除 census 558 整期重複匯入的 134 列（trap 020 待對紙本，不處理）。
 * 2. 刪除 14 筆與實際資料並存的 nothing。
 * 3. 為 4 個完全沒有資料列的 census＋trap 補 nothing。
 * 已修復的項目會略過；內容與預期不符時停止，整批回滾。
 */
return new class extends Migration
{
    private const REDUNDANT_NOTHING = [
        83 => [2, '035'], 2149 => [18, '039'], 4674 => [36, '058'], 13414 => [90, '035'],
        31264 => [213, '062'], 59973 => [418, '024'], 60432 => [420, '022'],
        70871 => [480, '051'], 70875 => [480, '052'], 70970 => [480, '091'],
        71333 => [482, '026'], 104975 => [695, '107'], 115277 => [772, '090'], 115391 => [773, '078'],
    ];

    private const MISSING_NOTHING = [[268, '033'], [273, '041'], [890, '092'], [1096, '008']];

    public function up(): void
    {
        $db = DB::connection('mysql2');

        $db->transaction(function () use ($db): void {
            // 空的開發／測試資料庫不處理。
            if (! $db->table('fulldata')->exists()) {
                return;
            }

            $delete = array_merge($this->census558Duplicates($db), $this->redundantNothing($db));

            if ($delete !== []) {
                $ids = array_map(fn ($row) => $row->id, $delete);
                $this->backup($delete);
                $db->table('fulldata')->whereIn('id', $ids)->delete();
            }

            foreach (self::MISSING_NOTHING as [$census, $trap]) {
                $censusExists = $db->table('fulldata')->where('census', $census)->exists();
                $trapExists = $db->table('fulldata')->where(compact('census', 'trap'))->exists();

                if (! $censusExists || $trapExists) {
                    continue;
                }

                $db->table('fulldata')->insert([
                    'census' => $census, 'trap' => $trap,
                    'csp' => 'nothing', 'sp' => 'NOTHING', 'identified' => 'Y',
                    'code' => 0, 'count' => 0, 'seeds' => '0', 'viability' => '0', 'fragments' => '0',
                    'sex' => '', 'identifier' => '張楊家豪', 'note' => '', 'checknote' => '',
                    'updated_id' => 'migration', 'updated_at' => now()->format('Y-m-d H:i:s'),
                ]);
            }
        });
    }

    private function census558Duplicates($db): array
    {
        $groups = $db->table('fulldata')
            ->where('census', 558)->where('trap', '!=', '020')
            ->orderBy('id')->lockForUpdate()->get()
            ->groupBy(fn ($row) => "{$row->trap}|{$row->csp}|{$row->code}");

        $sizes = $groups->map->count();

        if ($sizes->every(fn ($n) => $n === 1)) {
            return [];
        }

        if ($groups->count() !== 134 || ! $sizes->every(fn ($n) => $n === 2)) {
            throw new RuntimeException('census 558 的列數與查核時不同，未修改資料。');
        }

        return $groups->map(function ($pair) {
            [$keep, $drop] = $pair->values()->all();
            $content = fn ($row) => collect((array) $row)->except(['id', 'row_uuid', 'updated_id', 'updated_at'])->all();

            if ($content($keep) != $content($drop)) {
                throw new RuntimeException("census 558 id {$keep->id}／{$drop->id} 內容不同，未修改資料。");
            }

            return $drop;
        })->values()->all();
    }

    private function redundantNothing($db): array
    {
        $rows = [];

        foreach (self::REDUNDANT_NOTHING as $id => [$census, $trap]) {
            $row = $db->table('fulldata')->where('id', $id)->lockForUpdate()->first();

            if ($row === null) {
                continue;
            }

            $hasData = $db->table('fulldata')
                ->where(compact('census', 'trap'))->where('csp', '!=', 'nothing')->exists();

            if ((int) $row->census !== $census || $row->trap !== $trap || $row->csp !== 'nothing' || ! $hasData) {
                throw new RuntimeException("fulldata id {$id} 與查核時不同，未修改資料。");
            }

            $rows[] = $row;
        }

        return $rows;
    }

    private function backup(array $rows): void
    {
        $dir = storage_path('app/private/backups');

        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('無法建立備份目錄，未修改資料。');
        }

        $path = $dir.'/fs-seeds-fulldata-before-cleanup-20261216-'.now()->format('His').'.json';

        if (file_put_contents($path, json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('無法寫入備份，未修改資料。');
        }
    }

    public function down(): void
    {
        // 刪除的列保存於 storage/app/private/backups/fs-seeds-fulldata-before-cleanup-20261216-*.json，需人工回復。
    }
};
