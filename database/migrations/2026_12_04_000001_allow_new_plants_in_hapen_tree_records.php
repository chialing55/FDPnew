<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['record1', 'record2'] as $name) {
            Schema::connection('hapen_tree')->table($name, function (Blueprint $table): void {
                $table->unsignedBigInteger('source_id')->nullable()->change();
                $table->double('dbh99')->nullable()->change();
                $table->double('previous_pom')->nullable()->default(null)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['record1', 'record2'] as $name) {
            if (DB::connection('hapen_tree')->table($name)->whereNull('source_id')
                ->orWhereNull('dbh99')->orWhereNull('previous_pom')->exists()) {
                throw new RuntimeException('工作表已有缺少歷史來源或快照的資料，不可直接 rollback；請先由管理員確認，不會刪除新增植株。');
            }
        }
        foreach (['record1', 'record2'] as $name) {
            Schema::connection('hapen_tree')->table($name, function (Blueprint $table): void {
                $table->unsignedBigInteger('source_id')->nullable(false)->change();
                $table->double('dbh99')->nullable(false)->change();
                $table->double('previous_pom')->nullable(false)->default(1.3)->change();
            });
        }
    }
};
