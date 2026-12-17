<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    // 尾端帶全形空白的誤植牌號。
    private const WRONG = "F610\u{3000}";

    private const RIGHT = 'F610';

    public function up(): void
    {
        $db = DB::connection('mysql3');
        $exact = fn (string $table, string $column, string $value) => $db->table($table)
            ->whereRaw("BINARY `{$column}` = ?", [$value]);

        $individuals = $exact('seedling_individuals', 'mtag', self::WRONG)->get();
        $stems = $exact('seedling_stems', 'tag', self::WRONG)->get();
        $renameTag = $individuals->isNotEmpty() || $stems->isNotEmpty();

        if ($renameTag) {
            if ($individuals->count() !== 1 || $stems->count() !== 1 || $stems->first()->mtag !== self::WRONG) {
                throw new RuntimeException('F610 個體或枝幹筆數不符合修復條件，停止修復。');
            }
            if ($exact('seedling_individuals', 'mtag', self::RIGHT)->exists()
                || $exact('seedling_stems', 'tag', self::RIGHT)->exists()) {
                throw new RuntimeException('牌號 F610 已存在，需人工確認是否為同一株，停止修復。');
            }
        }

        // 1318.3 第 15 期量測為 -7（枝幹死亡、個體存活），status 應與主幹同為 A。
        $branch = $db->table('seedling_records')
            ->where('census', 15)->where('tag', '1318.3')->whereNull('deleted_at')->get();
        if ($branch->count() !== 1) {
            throw new RuntimeException('1318.3 第 15 期筆數不符合修復條件，停止修復。');
        }
        $branch = $branch->first();
        $fixStatus = $branch->status !== 'A';
        if ($fixStatus) {
            $mainStatus = $db->table('seedling_records')
                ->where('census', 15)->where('tag', '1318')->whereNull('deleted_at')->value('status');
            if ($branch->status !== 'D' || $mainStatus !== 'A'
                || [(float) $branch->ht, (int) $branch->cotno, (int) $branch->leafno] !== [-7.0, -7, -7]) {
                throw new RuntimeException('1318.3 第 15 期內容與預期不符，停止修復。');
            }
        }

        if (! $renameTag && ! $fixStatus) {
            return;
        }

        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory);
        $path = $directory.'/fs-seedling-f610-1318-'.date('Ymd-His').'.json';
        $backup = json_encode([
            'seedling_individuals' => $individuals,
            'seedling_stems' => $stems,
            'seedling_records' => $db->table('seedling_records')
                ->whereRaw('BINARY `tag` = ?', [self::WRONG])
                ->orWhere('id', $branch->id)->get(),
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if (File::put($path, $backup) === false) {
            throw new RuntimeException('無法寫入修復前備份，停止修復。');
        }

        $db->transaction(function () use ($db, $exact, $individuals, $branch, $renameTag, $fixStatus) {
            if ($renameTag) {
                // mtag 與 tag 的外鍵為 ON UPDATE CASCADE，枝幹 mtag 與調查紀錄 tag 會同步更新。
                $db->table('seedling_individuals')->where('id', $individuals->first()->id)
                    ->update(['mtag' => self::RIGHT]);
                $exact('seedling_stems', 'tag', self::WRONG)->update(['tag' => self::RIGHT]);
                $exact('seedling', 'tag', self::WRONG)->update(['tag' => self::RIGHT]);
                $exact('seedling', 'mtag', self::WRONG)->update(['mtag' => self::RIGHT]);

                if ($exact('seedling_stems', 'mtag', self::WRONG)->exists()
                    || $exact('seedling_records', 'tag', self::WRONG)->exists()) {
                    throw new RuntimeException('F610 外鍵未同步更新，停止修復。');
                }
            }
            if ($fixStatus) {
                $db->table('seedling_records')->where('id', $branch->id)->update(['status' => 'A']);
                $db->table('seedling')->where('census', 15)->where('tag', '1318.3')->update(['status' => 'A']);
            }
        });
    }

    public function down(): void
    {
        // 資料修復不自動還原，需要時依 storage/app/private/backups 的備份處理。
    }
};
