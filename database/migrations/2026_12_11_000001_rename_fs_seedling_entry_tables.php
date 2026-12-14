<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $disk = Storage::disk('local');
        if ($disk->exists('seedling-import/current.json')) {
            $receipt = json_decode($disk->get('seedling-import/current.json'), true, 512, JSON_THROW_ON_ERROR);
            if (($receipt['stage'] ?? null) !== 'completed') throw new RuntimeException('尚有未完成匯入，請先完成原有處理進度再改名。');
        }
        $schema = Schema::connection('mysql3');
        foreach ([1, 2] as $entry) {
            if ($schema->hasTable('slrecord'.$entry) && $schema->hasTable('record'.$entry)) {
                throw new RuntimeException('新舊工作表同時存在，停止以免覆寫：record'.$entry);
            }
        }
        foreach ([1, 2] as $entry) {
            $name = 'record'.$entry;
            if ($schema->hasTable('slrecord'.$entry)) $schema->rename('slrecord'.$entry, $name);
            if (!$schema->hasTable($name)) {
                $schema->create($name, function (Blueprint $table) use ($entry) {
                    $table->engine = 'InnoDB';
                    $table->increments('id');
                    $table->unsignedInteger('census');
                    $table->unsignedSmallInteger('year');
                    $table->unsignedTinyInteger('month');
                    $table->char('date', 10)->default('0000-00-00');
                    $table->unsignedSmallInteger('trap')->index();
                    $table->unsignedTinyInteger('plot');
                    foreach (['tag', 'mtag'] as $column) $table->string($column, 12);
                    $table->string('csp', 20);
                    $table->float('ht')->nullable();
                    foreach (['cotno', 'leafno'] as $column) $table->smallInteger($column)->nullable();
                    $table->unsignedSmallInteger('ind')->default(1);
                    $table->string('note')->default('');
                    $table->char('recruit', 2);
                    $table->char('status', 2);
                    $table->char('sprout', 5);
                    foreach (['x', 'y'] as $column) $table->smallInteger($column);
                    $table->string('updated_at')->default('');
                    $table->string('updated_id', 20)->default('');
                    $table->string('alternote')->default('');
                    if ($entry === 1) {
                        $table->boolean('alternote_completed')->default(false);
                        $table->timestamp('deleted_at')->nullable();
                    }
                });
            }
            if (!$schema->hasColumn($name, 'source_id')) $schema->table($name, fn (Blueprint $table) => $table->unsignedInteger('source_id')->nullable()->index());
            // 已有工作資料保留；只有能唯一連回前期正式紀錄時才補來源，不猜測識別碼。
            DB::connection('mysql3')->table($name)->whereNull('source_id')->orderBy('id')->chunkById(500, function ($rows) use ($name) {
                foreach ($rows as $row) {
                    $sources = DB::connection('mysql3')->table('seedling_records')->where('tag', $row->tag)
                        ->where('census', '<', (int) $row->census)->whereNull('deleted_at')
                        ->orderByDesc('census')->orderByDesc('id')->limit(2)->get(['id', 'census']);
                    if ($sources->isNotEmpty() && ($sources->count() === 1 || (int) $sources[0]->census !== (int) $sources[1]->census)) {
                        DB::connection('mysql3')->table($name)->where('id', $row->id)->update(['source_id' => $sources[0]->id]);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('mysql3');
        foreach ([1, 2] as $entry) {
            if ($schema->hasTable('slrecord'.$entry) || DB::connection('mysql3')->table('record'.$entry)->exists()) {
                throw new RuntimeException('工作表仍有資料或舊表已存在，停止回復，請先盤點。');
            }
        }
        foreach ([1, 2] as $entry) {
            $schema->table('record'.$entry, fn (Blueprint $table) => $table->dropColumn('source_id'));
            $schema->rename('record'.$entry, 'slrecord'.$entry);
        }
    }
};
