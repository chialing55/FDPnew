<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('hapen_tree');
        $schema->create('fs2ha_base', function (Blueprint $table): void {
            $table->id();
            $table->string('tag', 100)->nullable()->index();
            $table->string('spcode', 20)->nullable()->index();
            $table->unsignedSmallInteger('qx');
            $table->unsignedSmallInteger('qy');
            $table->string('subquad', 10)->nullable();
            foreach (['quadx', 'quady', 'plotx', 'ploty'] as $column) {
                $table->double($column)->nullable();
            }
        });
        $schema->create('fs2ha_splist', function (Blueprint $table): void {
            $table->id();
            $table->string('spcode', 20)->index();
            foreach (['common_name_c', 'taxon_id', 'name_id', 'simple_name', 'family', 'genus', 'epithet', 'subsp_var', 'family_c', 'genus_c'] as $column) {
                $table->string($column)->nullable();
            }
        });
        $schema->create('fs2ha_survey1999', function (Blueprint $table): void {
            $table->id();
            $table->string('tag', 100)->nullable()->index();
            $table->string('stemid', 120)->index();
            $table->unsignedSmallInteger('branch');
            $table->double('dbh');
            $table->unsignedSmallInteger('H')->nullable();
            $table->text('note')->nullable();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('hapen_tree');
        $schema->dropIfExists('fs2ha_survey1999');
        $schema->dropIfExists('fs2ha_splist');
        $schema->dropIfExists('fs2ha_base');
    }
};
