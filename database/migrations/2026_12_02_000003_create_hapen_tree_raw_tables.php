<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'fs2ha_base_raw' => ['tag', 'spcode', 'qx', 'qy', 'subquad', 'quadx', 'quady', 'plotx', 'ploty'],
            'fs2ha_survey1999_raw' => ['tag', 'stemid', 'branch', 'dbh', 'H', 'note'],
        ];
        foreach ($tables as $name => $columns) {
            Schema::connection('hapen_tree')->create($name, function (Blueprint $table) use ($columns): void {
                $table->id();
                foreach ($columns as $column) {
                    $table->text($column)->nullable();
                }
                $table->string('source_file');
                $table->unsignedInteger('source_row');
            });
        }
    }

    public function down(): void
    {
        Schema::connection('hapen_tree')->dropIfExists('fs2ha_survey1999_raw');
        Schema::connection('hapen_tree')->dropIfExists('fs2ha_base_raw');
    }
};
