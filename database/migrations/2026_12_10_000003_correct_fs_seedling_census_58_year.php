<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('mysql3');
        foreach (['seedling_records', 'seedling'] as $name) {
            if (Schema::connection('mysql3')->hasTable($name)) {
                $db->table($name)->where('census', 58)->where('year', 2024)->where('month', 2)
                    ->whereBetween('date', ['2025-02-01', '2025-02-28'])->update(['year' => 2025]);
            }
        }
        $db->table('seedling_cov')->where('year', 2024)->where('month', 2)
            ->whereBetween('date', ['2025-02-01', '2025-02-28'])->update(['year' => 2025]);
    }

    public function down(): void
    {
        throw new RuntimeException('調查年份資料修正不可自動還原，請使用執行前備份。');
    }
};
