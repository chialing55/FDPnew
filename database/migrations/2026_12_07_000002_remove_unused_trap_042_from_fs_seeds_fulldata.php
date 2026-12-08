<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('mysql2')->table('fulldata')
            ->where('trap', '042')
            ->delete();
    }

    public function down(): void
    {
        // Deleted research records must be restored from the pre-deployment backup.
        // Do not synthesize nothing rows: Trap 042 is no longer a valid survey trap.
    }
};
