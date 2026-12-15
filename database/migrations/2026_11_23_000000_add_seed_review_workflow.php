<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('mysql2');

        foreach (['dateinfo', 'record1', 'fulldata'] as $table) {
            DB::connection('mysql2')->statement("ALTER TABLE `{$table}` ENGINE=InnoDB");
        }

        $schema->table('dateinfo', function (Blueprint $table): void {
            if (! Schema::connection('mysql2')->hasColumn('dateinfo', 'review_started')) {
                $table->boolean('review_started')->default(false)->after('status');
            }
            if (! Schema::connection('mysql2')->hasColumn('dateinfo', 'scan_status')) {
                $table->string('scan_status', 32)->default('missing')->after('review_started');
            }
            if (! Schema::connection('mysql2')->hasColumn('dateinfo', 'scan_uploaded_at')) {
                $table->dateTime('scan_uploaded_at')->nullable()->after('scan_status');
            }
        });

        $schema->table('record1', function (Blueprint $table): void {
            if (! Schema::connection('mysql2')->hasColumn('record1', 'admin_modified')) {
                $table->boolean('admin_modified')->default(false)->after('checknote');
            }
            if (! Schema::connection('mysql2')->hasColumn('record1', 'admin_deleted')) {
                $table->boolean('admin_deleted')->default(false)->after('admin_modified');
            }
        });

        if (! $this->indexExists('record1', 'seed_record_census_trap_csp_code_index')) {
            $schema->table('record1', function (Blueprint $table): void {
                $table->index(['census', 'trap', 'csp', 'code'], 'seed_record_census_trap_csp_code_index');
            });
        }

        if (! $this->foreignKeyExists('record1', 'seed_record_census_foreign')) {
            $schema->table('record1', function (Blueprint $table): void {
                $table->foreign('census', 'seed_record_census_foreign')->references('census')->on('dateinfo')->restrictOnDelete();
            });
        }

        if (! $schema->hasTable('review_items')) {
            $schema->create('review_items', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->integer('census');
                $table->unsignedInteger('record1_id')->nullable();
                $table->string('trap', 8)->nullable();
                $table->string('csp', 100)->nullable();
                $table->string('code', 8)->nullable();
                $table->string('source', 16)->default('automatic');
                $table->boolean('new_to_trap')->default(false);
                $table->boolean('out_of_season')->default(false);
                $table->boolean('uncertain_species')->default(false);
                $table->boolean('viability_outlier')->default(false);
                $table->text('description')->nullable();
                $table->string('status', 32)->default('pending');
                $table->text('response')->nullable();
                $table->boolean('requires_species_photo')->default(false);
                $table->boolean('requires_label_photo')->default(false);
                $table->dateTime('supplement_requested_at')->nullable();
                $table->string('responded_by', 100)->nullable();
                $table->dateTime('responded_at')->nullable();
                $table->string('created_by', 100)->nullable();
                $table->string('confirmed_by', 100)->nullable();
                $table->dateTime('confirmed_at')->nullable();
                $table->timestamps();

                $table->index(['census', 'status']);
                $table->unique(['record1_id', 'source'], 'seed_review_record_source_unique');
                $table->foreign('census')->references('census')->on('dateinfo')->restrictOnDelete();
            });
        }

        if (! $schema->hasTable('census_files')) {
            $schema->create('census_files', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->integer('census');
                $table->unsignedBigInteger('review_item_id')->nullable();
                $table->string('file_type', 32);
                $table->string('original_filename');
                $table->string('storage_path');
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->text('note')->nullable();
                $table->string('uploaded_by', 100)->nullable();
                $table->dateTime('uploaded_at');
                $table->timestamps();

                $table->index(['census', 'file_type']);
                $table->index(['review_item_id', 'file_type']);
                $table->foreign('census')->references('census')->on('dateinfo')->restrictOnDelete();
                $table->foreign('review_item_id')->references('id')->on('review_items')->cascadeOnDelete();
            });
        }

        DB::connection('mysql2')->transaction(function (): void {
            DB::connection('mysql2')->table('dateinfo')->where('status', 'skipped')->update([
                'status' => 'not_surveyed',
            ]);

            DB::connection('mysql2')->table('dateinfo')
                ->whereExists(function ($query): void {
                    $query->selectRaw('1')->from('fulldata')->whereColumn('fulldata.census', 'dateinfo.census');
                })
                ->update(['status' => 'imported']);

            DB::connection('mysql2')->table('dateinfo')
                ->whereExists(function ($query): void {
                    $query->selectRaw('1')->from('record1')->whereColumn('record1.census', 'dateinfo.census');
                })
                ->whereNotExists(function ($query): void {
                    $query->selectRaw('1')->from('fulldata')->whereColumn('fulldata.census', 'dateinfo.census');
                })
                ->update(['status' => 'in_progress']);
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('mysql2');

        $schema->dropIfExists('census_files');
        $schema->dropIfExists('review_items');

        $schema->table('record1', function (Blueprint $table): void {
            $table->dropForeign('seed_record_census_foreign');
            if ($this->indexExists('record1', 'seed_record_census_trap_csp_code_unique')) {
                $table->dropUnique('seed_record_census_trap_csp_code_unique');
            }
            if ($this->indexExists('record1', 'seed_record_census_trap_csp_code_index')) {
                $table->dropIndex('seed_record_census_trap_csp_code_index');
            }
            $columns = array_values(array_filter(
                ['admin_modified', 'admin_deleted'],
                fn (string $column): bool => Schema::connection('mysql2')->hasColumn('record1', $column)
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        $schema->table('dateinfo', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['review_started', 'scan_status', 'scan_uploaded_at'],
                fn (string $column): bool => Schema::connection('mysql2')->hasColumn('dateinfo', $column)
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        foreach (['dateinfo', 'record1', 'fulldata'] as $table) {
            DB::connection('mysql2')->statement("ALTER TABLE `{$table}` ENGINE=MyISAM");
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        return DB::connection('mysql2')->table('information_schema.statistics')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $index)
            ->exists();
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        return DB::connection('mysql2')->table('information_schema.table_constraints')
            ->whereRaw('CONSTRAINT_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $constraint)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }
};
