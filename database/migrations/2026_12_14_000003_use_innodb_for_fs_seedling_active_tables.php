<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('mysql3');
        if ($db->getDriverName() !== 'mysql') return;

        // 明列操作中的資料表；歷史備份及已停用的 slrecord 中介表不轉換。
        $tables = $db->table('information_schema.TABLES')->where('TABLE_SCHEMA', $db->getDatabaseName())
            ->whereIn('TABLE_NAME', ['record1', 'record2', 'slcov1', 'slcov2', 'slroll1', 'slroll2',
                'seedling_individuals', 'seedling_stems', 'seedling_records', 'seedling_cov', 'seedling'])
            ->where('TABLE_TYPE', 'BASE TABLE')->get(['TABLE_NAME', 'ENGINE']);
        foreach ($tables as $table) {
            if (strcasecmp((string) $table->ENGINE, 'InnoDB') !== 0) {
                $db->statement('ALTER TABLE `'.$table->TABLE_NAME.'` ENGINE=InnoDB');
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('操作中資料表改用 InnoDB 後不可自動回復 MyISAM，以免失去交易保護；請依備份與實際狀態另行規劃。');
    }
};
