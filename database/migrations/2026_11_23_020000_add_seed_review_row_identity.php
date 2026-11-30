<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('mysql2');

        $schema->table('record1', function (Blueprint $table): void {
            $table->uuid('row_uuid')->nullable()->after('id');
            $table->unique('row_uuid', 'seed_record_row_uuid_unique');
        });
        $schema->table('fulldata', function (Blueprint $table): void {
            $table->uuid('row_uuid')->nullable()->after('id');
            $table->unique('row_uuid', 'seed_fulldata_row_uuid_unique');
        });
        $schema->table('review_items', function (Blueprint $table): void {
            $table->uuid('row_uuid')->nullable()->after('record1_id');
            $table->string('event_type', 32)->default('automatic_check')->after('source');
            $table->json('before_data')->nullable()->after('description');
            $table->json('after_data')->nullable()->after('before_data');
            $table->index(['census', 'row_uuid'], 'seed_review_census_row_uuid_index');
            $table->dropUnique('seed_review_record_source_unique');
        });

        DB::connection('mysql2')->table('record1')->orderBy('id')->each(function ($row): void {
            $uuid = (string) Str::uuid();
            DB::connection('mysql2')->table('record1')->where('id', $row->id)->update(['row_uuid' => $uuid]);
            DB::connection('mysql2')->table('review_items')->where('record1_id', $row->id)->update(['row_uuid' => $uuid]);
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('mysql2');
        $schema->table('review_items', function (Blueprint $table): void {
            $table->dropIndex('seed_review_census_row_uuid_index');
            $table->dropColumn(['row_uuid', 'event_type', 'before_data', 'after_data']);
            $table->unique(['record1_id', 'source'], 'seed_review_record_source_unique');
        });
        $schema->table('fulldata', function (Blueprint $table): void {
            $table->dropUnique('seed_fulldata_row_uuid_unique');
            $table->dropColumn('row_uuid');
        });
        $schema->table('record1', function (Blueprint $table): void {
            $table->dropUnique('seed_record_row_uuid_unique');
            $table->dropColumn('row_uuid');
        });
    }
};
