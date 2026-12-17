<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // 福山小苗整併表 seedling 新增物種代碼 sp，來源為 seedling_individuals.spcode（依 mtag 對應）。
    public function up(): void
    {
        $schema = Schema::connection('mysql3');

        if (! $schema->hasColumn('seedling', 'sp')) {
            $schema->table('seedling', function (Blueprint $table): void {
                $table->string('sp', 50)->default('')->after('csp');
            });
        }

        DB::connection('mysql3')->statement(
            "UPDATE seedling s
             JOIN seedling_individuals i ON i.mtag = s.mtag AND i.deleted_at IS NULL
             SET s.sp = COALESCE(i.spcode, '')"
        );
    }

    public function down(): void
    {
        $schema = Schema::connection('mysql3');

        if ($schema->hasColumn('seedling', 'sp')) {
            $schema->table('seedling', function (Blueprint $table): void {
                $table->dropColumn('sp');
            });
        }
    }
};
