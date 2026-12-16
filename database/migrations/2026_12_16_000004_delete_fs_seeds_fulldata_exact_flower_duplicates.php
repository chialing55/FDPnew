<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 福山種子雨 fulldata：刪除 7 組 code 6 除 id 外完全相同的重複列（2026-12-16 確認）。
 * 已刪除的列會略過；與保留列有任何欄位不同時停止，整批回滾。
 */
return new class extends Migration
{
    /** 刪除 id => 保留 id */
    private const DUPLICATES = [
        85759 => 85758, 90373 => 90372, 90393 => 90392, 100777 => 100776,
        101091 => 101090, 107804 => 107803, 193876 => 193875,
    ];

    public function up(): void
    {
        $db = DB::connection('mysql2');

        $db->transaction(function () use ($db): void {
            $delete = [];

            foreach (self::DUPLICATES as $dropId => $keepId) {
                $drop = $db->table('fulldata')->where('id', $dropId)->lockForUpdate()->first();

                if ($drop === null) {
                    continue;
                }

                $keep = $db->table('fulldata')->where('id', $keepId)->lockForUpdate()->first();
                $content = fn ($row) => collect((array) $row)->except('id')->all();

                if ($keep === null || (int) $drop->code !== 6 || $content($keep) !== $content($drop)) {
                    throw new RuntimeException("fulldata id {$keepId}／{$dropId} 與查核時不同，未修改資料。");
                }

                $delete[] = $drop;
            }

            if ($delete === []) {
                return;
            }

            $dir = storage_path('app/private/backups');

            if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
                throw new RuntimeException('無法建立備份目錄，未修改資料。');
            }

            $path = $dir.'/fs-seeds-fulldata-before-flower-dedup-20261216-'.now()->format('His').'.json';

            if (file_put_contents($path, json_encode($delete, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false) {
                throw new RuntimeException('無法寫入備份，未修改資料。');
            }

            $db->table('fulldata')->whereIn('id', array_column($delete, 'id'))->delete();
        });
    }

    public function down(): void
    {
        // 刪除的列保存於 storage/app/private/backups/fs-seeds-fulldata-before-flower-dedup-20261216-*.json，需人工回復。
    }
};
