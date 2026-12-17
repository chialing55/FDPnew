<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 福山種子雨 fulldata：依紙本核對結果處理 37 組 census＋trap＋csp＋code 重複（2026-12-17 確認）。
 * 32 組刪除一列（其中 19 組同時改保留列的 note），5 組兩列都保留並改 csp。
 * 已完成的組會略過；任一列與查核時不同即停止，整批回滾。
 * 清單中的組號對應紙本核對表 fs-seeds-paper-check-20261216.xlsx。
 */
return new class extends Migration
{
    /**
     * [census, trap, code, csp, 保留 id, 保留 count, 保留列原 note, 新 note（null 為不改), 刪除 id, 刪除 count, 刪除列 note]
     */
    private const MERGES = [
            [30, '054', 6, '栲屬', 3660, 1, '>50朵, 長尾栲', '>50朵, 長尾栲, 有兩種', 3663, 1, ''], // 1
            [31, '063', 6, '栲屬', 3840, 1, '>50朵, 長尾栲', '>50朵, 長尾栲; 烏來柯F,兩串', 3841, 1, '2串, 烏來柯'], // 2
            [86, '086', 6, '栲屬', 12622, 1, '烏來柯', '有兩種', 12621, 1, ''], // 5
            [95, '022', 6, 'UNKUNK', 14692, 1, '', null, 14691, 1, ''], // 6
            [144, '010', 6, '栲屬', 21948, 1, '看起來像兩種', '有兩種', 21949, 1, ''], // 9
            [183, '010', 6, '栲屬', 27115, 1, '長尾栲', '有兩種', 27116, 1, '烏來柯'], // 10
            [183, '023', 6, '栲屬', 27137, 1, '烏來柯', '有兩種', 27138, 1, '長尾栲'], // 11
            [184, '023', 6, '栲屬', 27293, 1, '烏來柯', '有兩種', 27294, 1, '長尾栲'], // 12
            [184, '025', 6, '栲屬', 27296, 1, '長尾栲', '有兩種', 27297, 1, '烏來柯'], // 13
            [184, '063', 6, '栲屬', 27354, 1, '長尾栲', '有兩種', 27355, 1, '烏來柯'], // 14
            [184, '070', 6, '栲屬', 27365, 1, '烏來柯', '有兩種', 27366, 1, '長尾栲'], // 15
            [184, '072', 6, '栲屬', 27370, 1, '烏來柯', '有兩種', 27371, 1, '長尾栲'], // 16
            [185, '023', 6, '栲屬', 27452, 1, '烏來柯', '有兩種', 27453, 1, '長尾栲'], // 17
            [185, '034', 6, '栲屬', 27467, 1, '烏來柯', '有兩種', 27469, 1, '長尾栲'], // 18
            [185, '045', 6, '栲屬', 27485, 1, '長尾栲', '有兩種', 27486, 1, '烏來柯'], // 19
            [185, '063', 6, '栲屬', 27515, 1, '烏來柯', '有兩種', 27516, 1, '長尾栲'], // 20
            [186, '023', 6, '栲屬', 27597, 1, '長尾栲', '有兩種', 27598, 1, '烏來柯'], // 21
            [186, '034', 6, '栲屬', 27612, 1, '烏來柯', '有兩種', 27613, 1, '長尾栲'], // 22
            [186, '072', 6, '栲屬', 27675, 1, '烏來柯', '有兩種', 27676, 1, '長尾栲'], // 23
            [535, '060', 2, '裏白饅頭果', 80003, 3, '', null, 80004, 1, ''], // 25
            [610, '081', 5, '香楠', 90697, 4, '', null, 90696, 4, ''], // 26
            [625, '107', 5, '黃杞', 93633, 2, '', null, 93632, 2, ''], // 27
            [669, '091', 5, '大明橘', 100775, 1, '', null, 100774, 1, ''], // 28
            [669, '091', 5, '茜草樹', 100779, 2, '', null, 100778, 2, ''], // 29
            [672, '060', 6, '毬蘭', 101520, 1, '', null, 101519, 1, ''], // 30
            [677, '081', 5, '山龍眼', 102491, 5, '', null, 102490, 5, ''], // 31
            [677, '082', 3, '山豬肝', 102493, 1, '', null, 102492, 1, ''], // 32
            [677, '082', 1, '柏拉木', 102495, 1, '', null, 102494, 1, ''], // 33
            [1190, '076', 5, '烏心石', 186122, 234, '', '檢查紙本數量', 186120, 354, ''], // 34
            [1231, '046', 6, '栲屬', 192555, 1, '', null, 192554, 1, ''], // 35
            [1231, '099', 6, '栲屬', 192672, 1, '', null, 192670, 1, ''], // 36
            [1232, '084', 3, '柏拉木', 192880, 1, '', null, 192876, 2, ''], // 37
    ];

    /**
     * id => [census, trap, code, count, note, 新 csp, 新 sp]，原 csp、sp 均為 UNKUNK
     */
    private const RENAMES = [
            11870 => [83, '041', 1, 1, 'csp: !菊1', 'UNKCOM1', 'UNKCOM1'], // 3
            11871 => [83, '041', 1, 1, 'csp: !菊2', 'UNKCOM2', 'UNKCOM2'], // 3
            12330 => [85, '070', 6, 1, 'csp: !殼斗', 'UNK1', 'UNK1'], // 4
            12331 => [85, '070', 6, 1, 'csp: !香楠', 'UNK2', 'UNK2'], // 4
            15484 => [99, '006', 5, 1, '', 'UNK1', 'UNK1'], // 7
            15485 => [99, '006', 5, 7, '', 'UNK2', 'UNK2'], // 7
            16320 => [103, '029', 5, 1, 'csp: !山龍眼', 'UNK1', 'UNK1'], // 8
            16321 => [103, '029', 5, 1, 'csp: !雞屎樹', 'UNK2', 'UNK2'], // 8
            46342 => [326, '094', 2, 2, '', 'UNK1', 'UNK1'], // 24
            46343 => [326, '094', 2, 1, '', 'UNK2', 'UNK2'], // 24
    ];

    public function up(): void
    {
        $db = DB::connection('mysql2');

        $db->transaction(function () use ($db): void {
            $find = fn (int $id) => $db->table('fulldata')->where('id', $id)->lockForUpdate()->first();
            $is = fn (?object $row, int $census, string $trap, int $code, string $csp, int $count, string $note): bool => $row !== null
                && (int) $row->census === $census && $row->trap === $trap && (int) $row->code === $code
                && $row->csp === $csp && (int) $row->count === $count && (string) $row->note === $note;

            $before = [];
            $delete = [];
            $update = [];

            foreach (self::MERGES as [$census, $trap, $code, $csp, $keepId, $keepCount, $keepNote, $newNote, $dropId, $dropCount, $dropNote]) {
                $keep = $find($keepId);
                $drop = $find($dropId);
                $finalNote = $newNote ?? $keepNote;

                if ($drop === null && $is($keep, $census, $trap, $code, $csp, $keepCount, $finalNote)) {
                    continue;
                }

                if (! $is($keep, $census, $trap, $code, $csp, $keepCount, $keepNote)
                    || ! $is($drop, $census, $trap, $code, $csp, $dropCount, $dropNote)) {
                    throw new RuntimeException("fulldata id {$keepId}／{$dropId} 與查核時不同，未修改資料。");
                }

                $before[] = $drop;
                $delete[] = $dropId;

                if ($newNote !== null) {
                    $before[] = $keep;
                    $update[$keepId] = ['note' => $newNote];
                }
            }

            foreach (self::RENAMES as $id => [$census, $trap, $code, $count, $note, $csp, $sp]) {
                $row = $find($id);

                if ($is($row, $census, $trap, $code, $csp, $count, $note) && $row->sp === $sp) {
                    continue;
                }

                if (! $is($row, $census, $trap, $code, 'UNKUNK', $count, $note) || $row->sp !== 'UNKUNK') {
                    throw new RuntimeException("fulldata id {$id} 與查核時不同，未修改資料。");
                }

                $before[] = $row;
                $update[$id] = ['csp' => $csp, 'sp' => $sp];
            }

            if ($before === []) {
                return;
            }

            $dir = storage_path('app/private/backups');

            if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
                throw new RuntimeException('無法建立備份目錄，未修改資料。');
            }

            $path = $dir.'/fs-seeds-fulldata-before-paper-check-20261217-'.now()->format('His').'.json';

            if (file_put_contents($path, json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false) {
                throw new RuntimeException('無法寫入備份，未修改資料。');
            }

            foreach ($update as $id => $values) {
                $db->table('fulldata')->where('id', $id)->update($values);
            }

            if ($delete !== []) {
                $db->table('fulldata')->whereIn('id', $delete)->delete();
            }
        });
    }

    public function down(): void
    {
        // 修改前與刪除的列保存於 storage/app/private/backups/fs-seeds-fulldata-before-paper-check-20261217-*.json，需人工回復。
    }
};
