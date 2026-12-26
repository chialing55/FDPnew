<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 福山種子雨：管理員修改事件逐筆記錄是否需要更正紙本（重新上傳掃描檔）。
 * 既有管理員新增／修改／刪除事件維持原本「需更正紙本」。
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('mysql2');
        if (! $schema->hasColumn('review_items', 'requires_paper_update')) {
            $schema->table('review_items', function (Blueprint $table): void {
                $table->boolean('requires_paper_update')->default(false)->after('requires_label_photo');
            });
        }

        DB::connection('mysql2')->table('review_items')
            ->whereIn('event_type', ['admin_change', 'admin_add', 'admin_delete'])
            ->update(['requires_paper_update' => true]);
    }

    public function down(): void
    {
        $schema = Schema::connection('mysql2');
        if ($schema->hasColumn('review_items', 'requires_paper_update')) {
            $schema->table('review_items', function (Blueprint $table): void {
                $table->dropColumn('requires_paper_update');
            });
        }
    }
};
