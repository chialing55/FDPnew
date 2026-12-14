<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('mysql3');
        // 已確認沒有歷史 merge_to；遇到非空值停止，不猜測號碼與 id 的對應。
        foreach (['seedling_individuals', 'seedling_stems'] as $name) {
            if ($schema->hasColumn($name, 'merge_to')
                && DB::connection('mysql3')->table($name)->whereNotNull('merge_to')->where('merge_to', '<>', '')->exists()) {
                throw new RuntimeException("{$name}.merge_to 已有資料，請先盤點後再執行。");
            }
        }
        foreach (['seedling_individuals', 'seedling_stems'] as $name) {
            if ($schema->hasColumn($name, 'merge_to')) {
                DB::connection('mysql3')->table($name)->where('merge_to', '')->update(['merge_to' => null]);
                $schema->table($name, fn (Blueprint $table) => $table->unsignedInteger('merge_to')->nullable()->change());
            } else {
                $schema->table($name, fn (Blueprint $table) => $table->unsignedInteger('merge_to')->nullable());
            }
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('mysql3');
        foreach (['seedling_individuals', 'seedling_stems'] as $name) {
            if (DB::connection('mysql3')->table($name)->whereNotNull('merge_to')->exists()) {
                throw new RuntimeException('已有改號 id 連結，不可自動回復為舊 mtag 語意，請使用備份還原。');
            }
        }
        $schema->table('seedling_individuals', fn (Blueprint $table) => $table->string('merge_to', 20)->nullable()->change());
        $schema->table('seedling_stems', fn (Blueprint $table) => $table->dropColumn('merge_to'));
    }
};
