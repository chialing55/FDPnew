<?php

namespace App\Services\NjsMortality;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/** 清理規則說明頁的內容：規則說明、各規則處理筆數，以及刪除與補上的資料列。 */
class CleaningSummary
{
    /** 個案修正依據的 xlsx 整理檔（2022–2025 年），檔名照原檔。 */
    public const XLSX_FILES = [
        'Lan' => 'LAN((1956x4筆資料).xlsx',
        'NanI' => 'NAN1(1476x4筆資料(塞掉53145-2-5-6)).xlsx',
    ];

    /** 個案修正：代碼 → [名稱, 說明]。先於規則套用。 */
    private const CASES = [
        'confirmed' => ['已確認個案', '前期與管理者討論，比對原始資料後修正，明細見下方。'],
        'xlsx_delete' => ['刪除資料列', 'xlsx 整理檔已刪除的資料列，明細見下方。'],
        'xlsx_insert' => ['補上資料列', '原始檔缺少、xlsx 整理檔補上的資料列，明細見下方。'],
        'xlsx_status_dead' => ['存活狀態由 A 改為 D／M', '採用 xlsx 整理檔的存活狀態。'],
        'xlsx_status' => ['存活狀態', '原始檔的存活狀態空白或須人工判斷，採用 xlsx 整理檔的值。'],
        'xlsx_999' => ['999 改為實際值', '原始檔以 999 標示待查的值，採用 xlsx 整理檔的實際值。'],
        'xlsx_revival_fill' => ['復活補值', '採用 xlsx 整理檔的觀察值。'],
        'xlsx_observation' => ['觀察值', '欄位錯位或未調查而補值，採用 xlsx 整理檔的觀察值。'],
        'xlsx_background' => ['背景資料', '座標、樹種等與其他年度不同，採用 xlsx 整理檔的值。'],
    ];

    /** 刪除原因：樣區|編號 → 說明；未列者只註明依 xlsx 整理檔刪除。 */
    private const DELETE_REASONS = [
        'Lan|16630-1' => '2022 年名單沒有，2023 年才出現且當年即記死亡，無 DBH、POM 資料',
        'NanI|52027-2' => '只有牌、無枝條，2023 年起已無此分枝的記錄',
        'NanI|53145-2' => '支柱根，不是分枝',
        'NanI|53145-5' => '支柱根，不是分枝',
        'NanI|53145-6' => '支柱根，不是分枝',
    ];

    private const INSERT_FROM_2024 = [
        '2023 年原始檔沒有此編號，2022、2024 年都有且皆存活',
        '前後兩次都存活，採用 xlsx 整理檔補上的 2024 年數值，備註註明 [以 2024 年資料補]',
    ];

    /** 補上的資料列：樣區|編號 → [補上原因, 如何補]；未列者只註明依 xlsx 整理檔補上。 */
    private const INSERT_NOTES = [
        'NanI|102-0024-0' => self::INSERT_FROM_2024,
        'NanI|102-0025-0' => self::INSERT_FROM_2024,
        'NanI|52625-0' => self::INSERT_FROM_2024,
        'NanI|52819-0' => self::INSERT_FROM_2024,
        'NanI|54134-0' => self::INSERT_FROM_2024,
        'NanI|96122-0' => [
            '2023 年原始檔沒有此編號，2022 年為 D1、2024 年為 D3',
            '狀態補為 D2，備註採用 xlsx 整理檔；已死亡，觀察值空白',
        ],
    ];

    /** 規則：代碼 → [名稱, 說明]，依執行順序排列。 */
    private const RULES = [
        'stem_form_combo' => ['主軸形態寫法', 'B/U 改為 U/B、B/P 改為 P/B、P/S 與 S/P 改為 P、U/S 改為 U；B->S 改為 S、S->B 改為 B，原寫法移入備註。'],
        'fungi_degree' => ['真菌感染度轉為有無', '2022–2024 年記感染程度（%），大於 0 改為 1。'],
        'presence_over_1' => ['真菌、昆蟲有無', '2025 年起記大於 1 的數字改為 1，原值移入備註。'],
        'climber_numeric' => ['纏繞植物類別記數字', '類別記數字且覆蓋度為 0，改為 N。'],
        'revival' => ['復活', '之後年度為 A 時，之前連續的 D／M 改為 A，原狀態移入備註。系統加上的備註都以 [ ] 括住。'],
        'revival_fill' => ['復活補值', '分枝由 D／M 改為 A 的年度，觀察值以復活當年的值補上，於資料修改逐筆確認。'],
        'whole_from_branch' => ['整株狀態統一', '有分枝為 A 時整株為 A；同一編號各列整株狀態不同時依分枝統一。各列一致記 D 或 M 者不修改，D 與 M 視為相同；各列都記 A 而分枝全為 D、M 者，於資料修改逐筆判斷。'],
        'status_count' => ['存活狀態次數重算', 'D、M 後的數字依連續年度重算；2022 年已有次數者沿用。'],
        'crown_vine_2022' => ['2022 年樹冠被藤覆蓋度', '2022 年調查表無此欄，一律改為空白。'],
        'dead_obs_zero' => ['D／M 分枝的觀察欄', '看整列判斷：只有 0、空白、999 或纏繞植物類別 N 者視為未調查，整列（含昆蟲）改為空白；有其他記錄者整列保留原值，包含 0 與 N。'],
        'uprooted_break_none' => ['主軸形態 U 的斷點', '斷點距離記 0 者改為空白（N）。'],
        'prostrate_leaning' => ['P 而偏斜小於 50°', 'P 改為 S、P/B 改為 B，備註加「[根露出]」。'],
        's_break_none_2022' => ['2022 年主軸形態 S 的斷點', '斷點距離記 0、且該分枝歷年都沒有斷折（B、U/B、P/B）者，視為沒有斷點，改為空白；有斷折記錄者於資料修改逐筆判斷。'],
        'roc_date' => ['調查日期', '民國年改為西元年。'],
        'date_format' => ['日期格式', '西元日期統一為 YYYY-MM-DD。'],
        'invalid_to_note' => ['無法存入欄位的值', '例：斷點記兩個值、數值欄記文字。改為空白，原值移入備註，於資料修改逐筆處理。'],
    ];

    /**
     * @return array{cases: list<array>, rules: list<array>, note_zero: array<string, int>, confirmed: list<array>, deleted: list<array>, inserted: list<array>}
     */
    public function build(): array
    {
        $db = DB::connection(HistoricalImportService::CONNECTION);
        $counts = $this->counts($db);

        return [
            'cases' => $this->describe(self::CASES, $counts['case'] ?? []),
            'rules' => $this->describe(self::RULES, $counts['rule'] ?? []),
            'note_zero' => $this->noteZeroCounts($db),
            'confirmed' => $this->confirmedChanges($db),
            'deleted' => $this->deletedRows($db),
            'inserted' => $this->insertedRows($db),
        ];
    }

    /** @return array<string, array<string, array{rows: array<string, int>, cells: int}>> 類型 → 代碼 → 筆數 */
    private function counts(Connection $db): array
    {
        $stems = $db->table('cleaning_changes')
            ->select(['change_type', 'code', 'plot_code', 'survey_year', 'tag', 'branch_no'])
            ->selectRaw('COUNT(*) AS cells')
            ->groupBy('change_type', 'code', 'plot_code', 'survey_year', 'tag', 'branch_no');

        $counts = [];
        foreach ($db->query()->fromSub($stems, 'changed')
            ->selectRaw('change_type, code, plot_code, COUNT(*) AS total_rows, SUM(cells) AS total_cells')
            ->groupBy('change_type', 'code', 'plot_code')->get() as $row) {
            $counts[$row->change_type][$row->code]['rows'][$row->plot_code] = (int) $row->total_rows;
            $counts[$row->change_type][$row->code]['cells'] = ($counts[$row->change_type][$row->code]['cells'] ?? 0) + (int) $row->total_cells;
        }

        return $counts;
    }

    /** 沒有處理到資料的規則仍列出（0 筆）；未列說明的代碼以代碼顯示，避免漏列。 */
    private function describe(array $definitions, array $counts): array
    {
        foreach (array_diff_key($counts, $definitions) as $code => $unused) {
            $definitions[$code] = [$code, ''];
        }

        $items = [];
        foreach ($definitions as $code => [$title, $description]) {
            $rows = [];
            foreach (HistoricalImportService::PLOTS as $plot) {
                $rows[$plot] = $counts[$code]['rows'][$plot] ?? 0;
            }
            $items[] = [
                'code' => $code, 'title' => $title, 'description' => $description,
                'rows' => $rows, 'cells' => $counts[$code]['cells'] ?? 0,
            ];
        }

        return $items;
    }

    /** 備註只記 0 屬格式轉換，不在修改紀錄內，由原始資料計算。 */
    private function noteZeroCounts(Connection $db): array
    {
        $counts = [];
        foreach (HistoricalImportService::PLOTS as $plot) {
            $counts[$plot] = 0;
            foreach (HistoricalImportService::YEARS as $year) {
                $counts[$plot] += $db->table(HistoricalImportService::rawTable($plot, $year))
                    ->whereRaw("TRIM(note) = '0'")->count();
            }
        }

        return $counts;
    }

    /** 已確認個案的修正明細，一格一列。 */
    private function confirmedChanges(Connection $db): array
    {
        return $db->table('cleaning_changes')->where('code', 'confirmed')
            ->orderBy('plot_code')->orderBy('survey_year')->orderBy('tag')->orderBy('branch_no')->orderBy('id')->get()
            ->map(fn (object $change): array => [
                'plot' => $change->plot_code, 'stem' => "{$change->tag}-{$change->branch_no}", 'year' => $change->survey_year,
                'field' => RecordEditService::FIELDS[$change->field] ?? $change->field,
                'old' => $change->old_value ?? '空白', 'new' => $change->new_value ?? '空白',
            ])->all();
    }

    /** 刪除的資料列，內容取自原始資料。 */
    private function deletedRows(Connection $db): array
    {
        $rows = [];
        foreach ($this->rowChanges($db, 'xlsx_delete') as $change) {
            $raw = $db->table($change->raw_table)->find($change->raw_id);
            $row = $this->rowInfo($change, $raw?->name, $raw?->whole_status, $raw?->branch_status, $raw?->note);
            $rows[] = $row + ['reason' => self::DELETE_REASONS["{$row['plot']}|{$row['stem']}"] ?? 'xlsx 整理檔已刪除'];
        }

        return $rows;
    }

    /** 補上的資料列，內容取自清理後資料。 */
    private function insertedRows(Connection $db): array
    {
        $rows = [];
        foreach ($this->rowChanges($db, 'xlsx_insert') as $change) {
            $cleaned = $db->table('cleaned_rows')->find($change->cleaned_row_id);
            $row = $this->rowInfo($change, $cleaned?->species_name, $cleaned?->whole_status, $cleaned?->branch_status, $cleaned?->note);
            [$reason, $method] = self::INSERT_NOTES["{$row['plot']}|{$row['stem']}"] ?? ['原始檔缺少', '採用 xlsx 整理檔的整列資料'];
            $rows[] = $row + ['reason' => $reason, 'method' => $method];
        }

        return $rows;
    }

    private function rowChanges(Connection $db, string $code): iterable
    {
        return $db->table('cleaning_changes')->where('code', $code)->where('field', 'row')
            ->orderBy('plot_code')->orderBy('tag')->orderBy('branch_no')->orderBy('survey_year')->get();
    }

    private function rowInfo(object $change, ?string $species, ?string $whole, ?string $branch, ?string $note): array
    {
        return [
            'plot' => $change->plot_code, 'stem' => "{$change->tag}-{$change->branch_no}", 'year' => $change->survey_year,
            'species' => $species, 'whole' => $whole, 'branch' => $branch, 'note' => $note,
        ];
    }
}
