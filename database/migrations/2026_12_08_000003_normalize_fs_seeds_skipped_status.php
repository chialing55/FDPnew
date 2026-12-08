<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('mysql2')->table('dateinfo')
            ->where('status', 'skipped')
            ->update(['status' => 'not_surveyed']);
    }

    public function down(): void
    {
        // Keep the unified status; original skipped rows cannot be distinguished afterwards.
    }
};
