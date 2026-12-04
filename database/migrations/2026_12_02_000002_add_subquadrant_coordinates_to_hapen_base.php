<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('hapen_tree')->table('fs2ha_base', function (Blueprint $table): void {
            $table->unsignedTinyInteger('subqx')->nullable();
            $table->unsignedTinyInteger('subqy')->nullable();
        });

        // Existing source data will be uploaded again with preprocessing.
        DB::connection('hapen_tree')->table('fs2ha_base')->delete();
    }

    public function down(): void
    {
        Schema::connection('hapen_tree')->table('fs2ha_base', function (Blueprint $table): void {
            $table->dropColumn(['subqx', 'subqy']);
        });
        // Deleted source rows are recoverable only from backup or a new upload.
    }
};
