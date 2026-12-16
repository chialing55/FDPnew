<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FIELDS = ['census', 'year', 'month', 'date', 'trap', 'plot', 'cov', 'ht', 'canopy', 'note'];

    public function up(): void
    {
        $db = DB::connection('mysql3');
        $rows = fn (int $trap, int $plot) => $db->table('seedling_cov')
            ->where('census', 30)->where('trap', $trap)->where('plot', $plot)->orderBy('id')->get();

        // 92-0 為 92-2 誤植。
        $plotZero = $rows(92, 0);
        if ($plotZero->count() > 1 || ($plotZero->count() === 1 && $rows(92, 2)->isNotEmpty())) {
            throw new RuntimeException('census 30 Trap 92 Plot 0／2 不符合修復條件，停止修復。');
        }

        // 12-1 重複的其中一筆（2010-10-29、cov 70、canopy U）為 1-2 誤植。
        $trap12 = $rows(12, 1);
        $misplaced = null;
        if ($trap12->count() > 2) {
            throw new RuntimeException('census 30 Trap 12 Plot 1 超過兩筆，停止修復。');
        }
        if ($trap12->count() === 2) {
            $matches = $trap12->filter(fn ($row) => $row->date === '2010-10-29' && abs((float) $row->cov - 70) < 0.001
                && $row->canopy === 'U');
            if ($matches->count() !== 1 || $rows(1, 2)->isNotEmpty()) {
                throw new RuntimeException('census 30 Trap 12 Plot 1／Trap 1 Plot 2 不符合修復條件，停止修復。');
            }
            $misplaced = $matches->first();
        }

        // 7-2 兩筆內容完全相同，刪除 id 較小的一筆。
        $trap7 = $rows(7, 2);
        $duplicate = null;
        if ($trap7->count() > 2) {
            throw new RuntimeException('census 30 Trap 7 Plot 2 超過兩筆，停止修復。');
        }
        if ($trap7->count() === 2) {
            $values = $trap7->map(fn ($row) => array_map(fn ($field) => (string) $row->{$field}, self::FIELDS));
            if ($values[0] !== $values[1]) {
                throw new RuntimeException('census 30 Trap 7 Plot 2 兩筆內容不同，停止修復。');
            }
            $duplicate = $trap7->first();
        }

        $db->transaction(function () use ($db, $plotZero, $misplaced, $duplicate) {
            if ($plotZero->count() === 1) {
                $db->table('seedling_cov')->where('id', $plotZero->first()->id)->update(['plot' => 2]);
            }
            if ($misplaced) {
                $db->table('seedling_cov')->where('id', $misplaced->id)->update(['trap' => 1, 'plot' => 2]);
            }
            if ($duplicate) {
                $db->table('seedling_cov')->where('id', $duplicate->id)->delete();
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('census 30 覆蓋度修復不可自動還原，請依執行前備份確認並還原。');
    }
};
