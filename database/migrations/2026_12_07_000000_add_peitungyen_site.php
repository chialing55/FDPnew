<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('sites')->updateOrInsert(
            ['code' => 'peitungyen'],
            [
                'name' => '北東眼山',
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('sites')->where('code', 'peitungyen')->delete();
    }
};
