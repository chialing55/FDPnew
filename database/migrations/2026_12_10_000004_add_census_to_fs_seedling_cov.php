<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('mysql3');
        $mapping = $db->table('seedling_records')->select('year', 'month')
            ->selectRaw('MIN(census) AS census, COUNT(DISTINCT census) AS census_count')
            ->groupBy('year', 'month')->get()->keyBy(fn ($row) => $row->year . ':' . $row->month);
        $months = $db->table('seedling_cov')->select('year', 'month')->distinct()->get();
        foreach ($months as $month) {
            $match = $mapping->get($month->year . ':' . $month->month);
            if (!$match || (int) $match->census_count !== 1 || (int) $match->census < 1) {
                throw new RuntimeException('seedling_cov 年月無法唯一對應 census：' . $month->year . '/' . $month->month);
            }
        }
        $schema = Schema::connection('mysql3');
        if (!$schema->hasColumn('seedling_cov', 'census')) {
            $schema->table('seedling_cov', fn (Blueprint $table) => $table->unsignedInteger('census')->nullable()->after('id'));
        }
        foreach ($months as $month) {
            $db->table('seedling_cov')->where('year', $month->year)->where('month', $month->month)
                ->update(['census' => (int) $mapping->get($month->year . ':' . $month->month)->census]);
        }
        $schema->table('seedling_cov', fn (Blueprint $table) => $table->unsignedInteger('census')->nullable(false)->change());
    }

    public function down(): void
    {
        Schema::connection('mysql3')->table('seedling_cov', fn (Blueprint $table) => $table->dropColumn('census'));
    }
};
