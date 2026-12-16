<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 福山種子雨 fulldata：census 558 trap 020 黑星櫻 code 5 三列相同，保留 83073，刪除 83074、83075（2026-12-16 確認）。
 * 已刪除時略過；與保留列有任何欄位不同時停止，整批回滾。
 */
return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('mysql2');

        $db->transaction(function () use ($db): void {
            $delete = $db->table('fulldata')->whereIn('id', [83074, 83075])->lockForUpdate()->get();

            if ($delete->isEmpty()) {
                return;
            }

            $keep = $db->table('fulldata')->where('id', 83073)->lockForUpdate()->first();
            $content = fn ($row) => collect((array) $row)->except('id')->all();

            if ($keep === null || (int) $keep->census !== 558 || $keep->trap !== '020' || (int) $keep->code !== 5
                || ! $delete->every(fn ($row) => $content($row) === $content($keep))) {
                throw new RuntimeException('census 558 trap 020 的資料與查核時不同，未修改資料。');
            }

            $dir = storage_path('app/private/backups');

            if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
                throw new RuntimeException('無法建立備份目錄，未修改資料。');
            }

            $path = $dir.'/fs-seeds-fulldata-before-558-trap-020-20261216-'.now()->format('His').'.json';

            if (file_put_contents($path, json_encode($delete, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false) {
                throw new RuntimeException('無法寫入備份，未修改資料。');
            }

            $db->table('fulldata')->whereIn('id', [83074, 83075])->delete();
        });
    }

    public function down(): void
    {
        // 刪除的列保存於 storage/app/private/backups/fs-seeds-fulldata-before-558-trap-020-20261216-*.json，需人工回復。
    }
};
