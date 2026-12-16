<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('mysql3');
        $db = DB::connection('mysql3');
        if (! $schema->hasTable('seedling_roll')) {
            $mysql = $db->getDriverName() === 'mysql';
            $schema->create('seedling_roll', function (Blueprint $table) use ($mysql) {
                if ($mysql) {
                    $table->engine = 'InnoDB';
                    $table->charset = 'utf8mb4';
                    $table->collation = 'utf8mb4_unicode_ci';
                }
                $table->increments('id');
                $table->unsignedInteger('census');
                $table->integer('year');
                $table->integer('month');
                $table->char('date', 10);
                $table->integer('trap');
                $table->integer('plot');
                $table->char('tag', 12);
                $table->string('note', 255)->nullable();
                $table->char('updated_id', 20)->nullable();
                $table->dateTime('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->index('census');
                $table->index('tag');
                $table->index(['trap', 'plot']);
            });
        }

        $sources = collect($schema->getTableListing())
            ->map(fn ($table) => basename(str_replace('.', '/', $table)))
            ->filter(fn ($table) => preg_match('/^slroll_\d{6}$/D', $table))->sort()->values();
        if ($sources->isEmpty()) return;

        // 依表名年月對應唯一 census；表內 year／month 有誤植，不採用。
        $rows = [];
        $seen = [];
        foreach ($sources as $source) {
            $year = (int) substr($source, 7, 4);
            $month = (int) substr($source, 11, 2);
            $censuses = $db->table('seedling_records')->where('year', $year)->where('month', $month)->distinct()->pluck('census');
            if ($censuses->count() !== 1) {
                throw new RuntimeException($source.' 無法依年月唯一對應 census，停止合併。');
            }
            $columns = $schema->getColumnListing($source);
            $idColumn = in_array('updated_id', $columns, true) ? 'updated_id' : 'update_id';
            $timeColumn = in_array('updated_at', $columns, true) ? 'updated_at' : 'update_date';
            foreach ($db->table($source)->orderBy('id')->get() as $row) {
                $values = [
                    'census' => (int) $censuses->first(), 'year' => $year, 'month' => $month,
                    'date' => trim((string) $row->date), 'trap' => (int) $row->trap, 'plot' => (int) $row->plot,
                    'tag' => trim((string) $row->tag), 'note' => trim((string) $row->note) === '' ? null : $row->note,
                ];
                $date = DateTime::createFromFormat('!Y-m-d', $values['date']);
                if (! $date || $date->format('Y-m-d') !== $values['date'] || $values['tag'] === '') {
                    throw new RuntimeException($source.' id '.$row->id.' 的日期或 tag 不正確，停止合併。');
                }
                // 完全相同的撿到環紀錄（含跨表重複帶入）只保留第一筆。
                $key = json_encode([$values['date'], $values['trap'], $values['plot'], $values['tag'], $values['note']]);
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $rows[] = $values + [
                    'updated_id' => trim((string) ($row->{$idColumn} ?? '')) ?: null,
                    'updated_at' => $this->timestamp($row->{$timeColumn} ?? null, $source, $row->id),
                ];
            }
        }

        $signature = fn ($items) => collect($items)
            ->map(fn ($row) => json_encode(array_map('strval', array_intersect_key((array) $row,
                array_flip(['census', 'year', 'month', 'date', 'trap', 'plot', 'tag', 'note', 'updated_id', 'updated_at'])))))
            ->sort()->values()->all();
        $censusList = collect($rows)->pluck('census')->unique()->values()->all();
        $existing = $db->table('seedling_roll')->whereIn('census', $censusList)->get();
        if ($existing->isEmpty()) {
            $db->transaction(function () use ($db, $rows) {
                foreach (array_chunk($rows, 500) as $chunk) $db->table('seedling_roll')->insert($chunk);
            });
            $existing = $db->table('seedling_roll')->whereIn('census', $censusList)->get();
        }
        if ($signature($existing) !== $signature($rows)) {
            throw new RuntimeException('seedling_roll 與 slroll_YYYYMM 歷史表內容不符，未刪除歷史表。');
        }

        // 合併內容核對一致後才刪除歷史表。
        foreach ($sources as $source) $schema->drop($source);
    }

    private function timestamp(mixed $value, string $source, mixed $id): ?string
    {
        $value = str_replace('.', '-', trim((string) $value));
        if ($value === '') return null;
        if (strlen($value) === 10) $value .= ' 00:00:00';
        $time = DateTime::createFromFormat('!Y-m-d H:i:s', $value);
        if (! $time || $time->format('Y-m-d H:i:s') !== $value) {
            throw new RuntimeException($source.' id '.$id.' 的更新時間無法辨識，停止合併。');
        }

        return $value;
    }

    public function down(): void
    {
        throw new RuntimeException('撿到環歷史表已合併並刪除，不可自動還原，請依執行前備份確認並還原。');
    }
};
