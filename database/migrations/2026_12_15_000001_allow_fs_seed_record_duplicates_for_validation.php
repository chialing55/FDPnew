<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_INDEX = 'seed_record_census_trap_csp_code_unique';
    private const INDEX = 'seed_record_census_trap_csp_code_index';

    public function up(): void
    {
        $schema = Schema::connection('mysql2');
        if (! $schema->hasTable('record1')) return;

        // census 的外鍵可能使用舊索引，先建立替代索引才可移除。
        if (! $schema->hasIndex('record1', self::INDEX)) {
            $schema->table('record1', fn (Blueprint $table) => $table->index(['census', 'trap', 'csp', 'code'], self::INDEX));
        }
        if ($schema->hasIndex('record1', self::OLD_INDEX, 'unique')) {
            $schema->table('record1', fn (Blueprint $table) => $table->dropUnique(self::OLD_INDEX));
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('mysql2');
        if (! $schema->hasTable('record1')) return;

        $duplicates = DB::connection('mysql2')->table('record1')->select('census', 'trap', 'csp', 'code')
            ->groupBy('census', 'trap', 'csp', 'code')->havingRaw('COUNT(*) > 1')->exists();
        if ($duplicates) throw new RuntimeException('record1 含重複組合，無法恢復唯一索引；請先人工確認資料，不會自動刪除。');

        if (! $schema->hasIndex('record1', self::OLD_INDEX, 'unique')) {
            $schema->table('record1', fn (Blueprint $table) => $table->unique(['census', 'trap', 'csp', 'code'], self::OLD_INDEX));
        }
        if ($schema->hasIndex('record1', self::INDEX)) {
            $schema->table('record1', fn (Blueprint $table) => $table->dropIndex(self::INDEX));
        }
    }
};
