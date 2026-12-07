<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('mysql2')->table('review_items')
            ->where('source', 'automatic')
            ->where('status', 'pending')
            ->where('uncertain_species', false)
            ->update(['requires_species_photo' => false]);

        DB::connection('mysql2')->table('review_items')
            ->where('source', 'automatic')
            ->where('status', 'pending')
            ->where('uncertain_species', true)
            ->update(['requires_species_photo' => true]);
    }

    public function down(): void
    {
        DB::connection('mysql2')->table('review_items')
            ->where('source', 'automatic')
            ->where('status', 'pending')
            ->update(['requires_species_photo' => true]);
    }
};
