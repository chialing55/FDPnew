<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('mysql2')->table('splist')
            ->where('sp', 'DENDCH')
            ->whereNull('fruiting_ht')
            ->update(['fruiting_ht' => 'A']);
    }

    public function down(): void
    {
        // Restore the original value from the backup if required.
    }
};
