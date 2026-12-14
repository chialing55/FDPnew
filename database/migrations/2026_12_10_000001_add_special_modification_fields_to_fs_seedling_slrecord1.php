<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('mysql3');
        // 工作表可能尚未建立，由建立調查名單流程建立完整結構。
        if (!$schema->hasTable('slrecord1')) {
            return;
        }
        if (!$schema->hasColumn('slrecord1', 'alternote_completed')) {
            $schema->table('slrecord1', function (Blueprint $table): void {
                $table->boolean('alternote_completed')->default(false);
            });
        }
        if (!$schema->hasColumn('slrecord1', 'deleted_at')) {
            $schema->table('slrecord1', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('mysql3');
        if (!$schema->hasTable('slrecord1')) {
            return;
        }
        foreach (['alternote_completed', 'deleted_at'] as $column) {
            if ($schema->hasColumn('slrecord1', $column)) {
                $schema->table('slrecord1', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
