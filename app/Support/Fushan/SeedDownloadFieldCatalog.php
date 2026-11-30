<?php

namespace App\Support\Fushan;

final class SeedDownloadFieldCatalog
{
    /**
     * Only research data fields may be exposed by downloads. Keeping these as
     * allowlists prevents newly added maintenance columns from leaking into
     * exported files automatically.
     */
    private const FULLDATA_COLUMNS = [
        'census',
        'trap',
        'sp',
        'csp',
        'code',
        'count',
        'seeds',
        'viability',
        'fragments',
        'sex',
        'identified',
        'identifier',
        'note',
    ];

    private const JOINED_DATE_COLUMNS = [
        'date',
        'dare',
        'date1',
        'year',
        'tyear',
        'month',
        'period',
    ];

    private const DATEINFO_COLUMNS = [
        'census',
        'date',
        'dare',
        'date1',
        'year',
        'tyear',
        'month',
        'period',
        'workers',
        'note',
    ];

    private const DEFINITIONS = [
        'census' => ['種子網收集調查期次', '整數；下載範圍包含所選起訖 census。'],
        'trap' => ['種子網編號', '正式格式為三碼，例如 002。'],
        'sp' => ['物種代碼', '由物種名錄帶入；nothing 使用 NOTHING，未對應時可為空白。'],
        'csp' => ['調查使用的中文種類名稱', '不確定種類使用 UNKNOWN 名稱；nothing 表示該網該期無分類資料。'],
        'code' => ['調查內容類別', '0 為 nothing；1 成熟果實、2 種子、3 附屬物、4 碎片、5 未熟果、6 花。'],
        'count' => ['該類別的計數值', '須搭配 code 判讀；不適用值依既有資料規則保存。'],
        'seeds' => ['種子數', '須搭配 code 判讀；無法計數時可能為 NA。'],
        'viability' => ['種子活性資料', '須搭配 code 與種子數判讀；可能為數值、0、NA 或空白。'],
        'fragments' => ['碎片 3 數量', '只在適用的類別記錄；不適用時可能為 0 或空白。'],
        'sex' => ['花的性別', '長葉木薑子等需要時使用 F、M 或 MF；其他資料通常空白。'],
        'identified' => ['種類是否已鑑定', '通常為 Y 或 N；須與 sp、csp 一併判讀。'],
        'identifier' => ['鑑定者', '保存輸入或確認種類的人員名稱。'],
        'note' => ['資料備註', '保存疑似種類、判讀線索或其他調查補充。'],
        'date' => ['實際種子網收集日期', '來自 dateinfo；日期格式依資料庫原值輸出。'],
        'dare' => ['歷史日期欄位', '來自 dateinfo 的既有欄位；使用前須確認該批資料的歷史用途。'],
        'date1' => ['資料歸屬日期', '由收集日期推算，用於歸屬年月及期別。'],
        'year' => ['資料歸屬年份', '由 date1／收集日期規則推算。'],
        'tyear' => ['資料歸屬年份', '新版資料庫使用的年份欄位；由 date1／收集日期規則推算。'],
        'month' => ['資料歸屬月份', '由 date1／收集日期規則推算。'],
        'period' => ['月份內期別', '依調查日期規則分為月初、月中或月底等既有代碼。'],
        'workers' => ['調查人員', '多位人員依系統既有格式保存。'],
    ];

    public static function fulldataColumns(array $availableColumns): array
    {
        return self::availableColumns(self::FULLDATA_COLUMNS, $availableColumns);
    }

    public static function joinedDateColumns(array $availableColumns): array
    {
        return self::availableColumns(self::JOINED_DATE_COLUMNS, $availableColumns);
    }

    public static function dateinfoColumns(array $availableColumns): array
    {
        return self::availableColumns(self::DATEINFO_COLUMNS, $availableColumns);
    }

    public static function rows(array $columns): array
    {
        return array_map(function (string $column): array {
            [$meaning, $limitation] = self::DEFINITIONS[$column] ?? [
                '資料表既有欄位',
                '依資料庫原值輸出；欄位用途尚待資料管理者補充確認。',
            ];

            return [$column, $meaning, $limitation];
        }, $columns);
    }

    private static function availableColumns(array $allowedColumns, array $availableColumns): array
    {
        return array_values(array_intersect($allowedColumns, $availableColumns));
    }
}
