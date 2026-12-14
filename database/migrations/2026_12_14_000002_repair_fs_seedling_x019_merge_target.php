<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('mysql3');
        $individuals = $db->table('seedling_individuals')->where('mtag', 'X019')->get();
        $stems = $db->table('seedling_stems')->where('mtag', 'X019')->get();
        if ($individuals->isEmpty() && $stems->isEmpty()) return;
        if ($individuals->count() !== 1 || $stems->count() !== 1
            || $stems[0]->tag !== 'X019' || strtoupper((string) $stems[0]->sprout) !== 'FALSE') {
            throw new RuntimeException('X019 個體或枝幹不符合單一主幹的修復條件，停止修復。');
        }
        $targets = $db->table('seedling_individuals')->where('mtag', '4762')->whereNull('deleted_at')->whereNull('merge_to')->get();
        $branches = $db->table('seedling_stems')->where('tag', '4762.1')->where('mtag', '4762')
            ->whereNull('deleted_at')->whereNull('merge_to')->get();
        if ($targets->count() !== 1 || $branches->count() !== 1 || strtoupper((string) $branches[0]->sprout) !== 'TRUE') {
            throw new RuntimeException('找不到唯一有效的 4762 個體及 4762.1 分支，停止修復 X019。');
        }
        $individual = $individuals[0];
        $stem = $stems[0];
        if (($individual->merge_to !== null && (int) $individual->merge_to !== (int) $targets[0]->id)
            || ($stem->merge_to !== null && (int) $stem->merge_to !== (int) $branches[0]->id)) {
            throw new RuntimeException('X019 已有不同的 merge_to，停止修復。');
        }
        if ($db->table('seedling_records')->where('tag', 'X019')->exists()) {
            throw new RuntimeException('X019 仍有調查紀錄，停止修復以免遺漏轉移資料。');
        }
        foreach (['record1', 'record2', 'slrecord1', 'slrecord2'] as $table) {
            if (Schema::connection('mysql3')->hasTable($table)
                && $db->table($table)->where(fn ($query) => $query->where('mtag', 'X019')->orWhere('tag', 'X019'))->exists()) {
                throw new RuntimeException('X019 仍有工作資料，停止修復：'.$table);
            }
        }
        $deletedAt = $stem->deleted_at ?? now()->toDateTimeString();
        $db->transaction(function () use ($db, $individual, $stem, $targets, $branches, $deletedAt) {
            $db->table('seedling_individuals')->where('id', $individual->id)->update([
                'deleted_at' => $individual->deleted_at ?? $deletedAt, 'merge_to' => $targets[0]->id,
            ]);
            $db->table('seedling_stems')->where('id', $stem->id)->update([
                'deleted_at' => $deletedAt, 'merge_to' => $branches[0]->id,
            ]);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('X019 改號關聯修復不可自動還原，請依執行前備份確認並還原。');
    }
};
