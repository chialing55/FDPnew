<?php

namespace App\Services\Hapen;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TreeEntryPreparationService
{
    public const MIGRATION = 'database/migrations/2026_12_03_000001_create_hapen_tree_record_tables.php';

    public function ready(string $entry = '1'): bool
    {
        if (! in_array($entry, ['1', '2'], true)) {
            return false;
        }

        return Schema::connection('hapen_tree')->hasTable('record'.$entry)
            && DB::connection('hapen_tree')->table('record'.$entry)->exists();
    }

    public function prepare(string $actor): int
    {
        $db = DB::connection('hapen_tree');
        $mysql = $db->getDriverName() === 'mysql';
        if ($mysql && (int) $db->selectOne('SELECT GET_LOCK(?, 10) AS acquired', ['hapen_tree.prepare_entry'])->acquired !== 1) {
            throw ValidationException::withMessages(['prepare' => '另一個建立作業正在執行，請稍後重試。']);
        }
        try {
            if (! Schema::connection('hapen_tree')->hasTable('record1') || ! Schema::connection('hapen_tree')->hasTable('record2')) {
                throw ValidationException::withMessages(['prepare' => '請先由管理員執行輸入資料表 migration，再建立輸入名單。']);
            }
            if ($this->ready('1') || $this->ready('2')) {
                throw ValidationException::withMessages(['prepare' => '輸入資料表已有資料，不可重複建立或覆寫。']);
            }
            $source = app(TreeRecordPaperService::class)->source();
            if ($source['rows'] === [] || $source['excluded'] !== []) {
                throw ValidationException::withMessages(['prepare' => '請先處理來源資料問題，確認紀錄紙名單完整後再建立輸入資料表。']);
            }

            return $db->transaction(function () use ($db, $source, $actor): int {
                if ($db->table('record1')->exists() || $db->table('record2')->exists()) {
                    throw ValidationException::withMessages(['prepare' => '輸入資料表已有資料，本次未寫入。']);
                }
                $now = now();
                $species = $db->table('fs2ha_base')->pluck('spcode', 'tag');
                $rows = array_map(fn (array $row) => [
                    'source_id' => $row['source_id'], 'stemid' => $row['stemid'],
                    'tag' => $row['tag'], 'branch' => $row['branch'],
                    'qx' => $row['qx'], 'qy' => $row['qy'], 'sqx' => $row['subqx'], 'sqy' => $row['subqy'],
                    'spcode' => $species[$row['tag']] ?? null, 'csp' => $row['csp'],
                    'dbh99' => $row['dbh'], 'previous_pom' => 1.3, 'pom' => 1.3,
                    'note' => $row['note'], 'created_by' => $actor,
                    'created_at' => $now, 'updated_at' => $now,
                ], $source['rows']);
                foreach (array_chunk($rows, 500) as $chunk) {
                    $db->table('record1')->insert($chunk);
                    $db->table('record2')->insert($chunk);
                }

                return count($rows);
            });
        } finally {
            if ($mysql) {
                $db->select('SELECT RELEASE_LOCK(?)', ['hapen_tree.prepare_entry']);
            }
        }
    }
}
