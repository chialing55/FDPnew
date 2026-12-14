<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('mysql3');
        $query = $db->table('seedling_individuals')
            ->whereNull('deleted_at')
            ->whereNull('merge_to')
            ->where(fn ($query) => $query->whereNull('csp')->orWhereRaw("TRIM(csp) = ''"))
            // 包含已軟刪除的關聯；仍有任何歷史關聯者不屬於此次修復範圍。
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('seedling_stems as st')
                ->whereColumn('st.mtag', 'seedling_individuals.mtag'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('seedling_records as r')
                ->whereColumn('r.tag', 'seedling_individuals.mtag'));

        foreach (['record1', 'record2', 'slrecord1', 'slrecord2'] as $table) {
            if (Schema::connection('mysql3')->hasTable($table)) {
                $query->whereNotExists(fn ($query) => $query->selectRaw('1')->from($table)
                    ->where(fn ($query) => $query->whereColumn($table.'.mtag', 'seedling_individuals.mtag')
                        ->orWhereColumn($table.'.tag', 'seedling_individuals.mtag')));
            }
        }

        $query->update(['deleted_at' => now()->toDateTimeString()]);
    }

    public function down(): void
    {
        throw new RuntimeException('無名稱孤立個體資料修復不可自動還原，請依執行前備份確認並還原。');
    }
};
