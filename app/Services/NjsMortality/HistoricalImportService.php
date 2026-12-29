<?php

namespace App\Services\NjsMortality;

use Illuminate\Database\Connection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 南仁山樹木健康歷史資料匯入：一次上傳 2022–2026 年 10 個原始 CSV，
 * 依序取代 raw、重建 cleaned 與 cleaning_changes、重建正式資料，並建立研究物種連結。
 * 流程見 docs/data-management/research/nanjenshan/mortality/data-upload.md。
 */
class HistoricalImportService
{
    public const CONNECTION = 'njs_mortality';

    public const PLOTS = ['Lan', 'NanI'];

    public const YEARS = [2022, 2023, 2024, 2025, 2026];

    /** 原始表頭 → raw 欄名（與 migration 2026_12_23_000001 相同）。 */
    private const RAW_COLUMNS = [
        'X1' => 'x1', 'Y1' => 'y1', 'X2' => 'x2', 'Y2' => 'y2', 'TAG' => 'tag', 'b' => 'b', 'Name' => 'name',
        'POM19' => 'pom19', 'D19' => 'd19', 'DBH' => 'dbh', 'Year' => 'year',
        '整株狀態' => 'whole_status', '整株存活狀態' => 'whole_status',
        'Tag-B狀態' => 'branch_status', 'Tag.B狀態' => 'branch_status', '分枝存活狀態' => 'branch_status',
        '存活長度' => 'living_length',
        '樹冠光照度' => 'light', '葉冠光照度' => 'light',
        '葉冠完整度' => 'leaf_crown', '枝冠完整度' => 'branch_crown',
        '真菌感染度' => 'fungi', '真菌有無' => 'fungi',
        '纏繞植物' => 'climber', '纏繞植物種類' => 'climber', '纏繞植物類別' => 'climber',
        '纏繞覆蓋度' => 'climber_cover', '纏繞植物覆蓋度' => 'climber_cover',
        'Tag-B死狀' => 'branch_dead_form',
        '主軸形態' => 'stem_form', '主軸型態' => 'stem_form',
        '主軸斷點離離' => 'break_height', '主軸斷點距離' => 'break_height', '主軸斷點離樹基距離' => 'break_height',
        '主軸偏斜' => 'leaning',
        '主軸異常度' => 'abnormal_growth', '主軸異常增生度' => 'abnormal_growth', '主軸異常增生' => 'abnormal_growth',
        '樹冠被藤蓋比' => 'crown_vine', '樹冠被藤覆蓋度' => 'crown_vine', '樹冠被藤覆蓋程度' => 'crown_vine',
        '昆蟲' => 'insect', '昆蟲有無' => 'insect',
        'Note' => 'note', 'Note2022' => 'note', 'Note2023' => 'note', 'Note2024' => 'note', 'Note2025' => 'note',
        'Note 2025' => 'previous_note',
        '調查者' => 'surveyor', '紀錄者' => 'recorder', '拍照者' => 'photographer', '調查日期' => 'survey_date',
    ];

    private const CHUNK = 500;

    public function __construct(
        private HistoricalDataCleaner $cleaner,
        private CaseCorrections $cases,
    ) {}

    public static function rawTable(string $plot, int $year): string
    {
        return 'raw_'.strtolower($plot).'_'.$year;
    }

    /** 各資料表目前筆數，供上傳頁顯示。 */
    public static function counts(): array
    {
        $db = DB::connection(self::CONNECTION);
        $raw = [];
        foreach (self::PLOTS as $plot) {
            foreach (self::YEARS as $year) {
                $raw["{$plot}_{$year}"] = $db->table(self::rawTable($plot, $year))->count();
            }
        }
        $cleaned = array_fill_keys(array_keys($raw), 0);
        foreach ($db->table('cleaned_rows')->selectRaw('plot_code, survey_year, COUNT(*) AS total')
            ->groupBy('plot_code', 'survey_year')->get() as $row) {
            $cleaned["{$row->plot_code}_{$row->survey_year}"] = (int) $row->total;
        }

        return [
            'raw' => $raw,
            'cleaned_by_file' => $cleaned,
            'cleaned' => $db->table('cleaned_rows')->count(),
            'changes' => $db->table('cleaning_changes')->count(),
            'trees' => $db->table('trees')->count(),
            'stems' => $db->table('stems')->count(),
            'records' => $db->table('stem_records')->count(),
        ];
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return array<string, int> 各階段筆數
     */
    public function import(array $files, ?int $userId): array
    {
        $db = DB::connection(self::CONNECTION);
        $this->ensureRebuildAllowed($db);

        $parsed = $this->parseFiles($files);
        $this->clean($parsed); // 先檢查個案修正與資料列，有誤時不動資料庫

        $result = $db->transaction(function () use ($db, $parsed, $userId): array {
            $rawIds = $this->replaceRaw($db, $parsed);
            $cleaned = $this->clean($parsed, $rawIds);
            $changeCount = $this->replaceCleaned($db, $cleaned);
            $formal = $this->rebuildFormal($db, $userId);

            return [
                'raw' => array_sum(array_map('count', $parsed)),
                'cleaned' => array_sum(array_map(fn (array $c): int => count($c['rows']), $cleaned)),
                'changes' => $changeCount,
            ] + $formal;
        });

        $result['linked_species'] = $this->linkResearchSpecies($db);

        return $result;
    }

    /** 正式資料已開始修改或已有 2027 年起的記錄時，不得以歷史資料重建。 */
    private function ensureRebuildAllowed(Connection $db): void
    {
        $blocked = $db->table('stem_records')
            ->where(fn ($query) => $query->where('survey_year', '>', max(self::YEARS))->orWhereNotNull('updated_by'))
            ->exists()
            || $db->table('review_items')->whereNotNull('completed_at')->exists();

        if ($blocked) {
            throw ValidationException::withMessages([
                'files' => '正式資料已有修改紀錄、已完成的資料修改項目或 2027 年起的調查記錄，不能再以歷史資料重建。',
            ]);
        }
    }

    /** @return array<string, list<array{source_row: int, values: array<string, ?string>}>> 鍵為 Lan_2022 等 */
    private function parseFiles(array $files): array
    {
        $expected = [];
        foreach (self::PLOTS as $plot) {
            foreach (self::YEARS as $year) {
                $expected[strtolower("{$plot}_{$year}.csv")] = "{$plot}_{$year}";
            }
        }

        $parsed = [];
        foreach ($files as $file) {
            $name = strtolower($file->getClientOriginalName());
            $key = $expected[$name] ?? null;
            if ($key === null) {
                throw ValidationException::withMessages(['files' => "檔名「{$file->getClientOriginalName()}」不是預期的原始檔名稱。"]);
            }
            if (isset($parsed[$key])) {
                throw ValidationException::withMessages(['files' => "「{$key}.csv」重複上傳。"]);
            }
            $parsed[$key] = $this->readCsv($file->getRealPath(), $key);
        }

        $missing = array_diff($expected, array_keys($parsed));
        if ($missing !== []) {
            throw ValidationException::withMessages([
                'files' => '必須一次上傳 10 個原始檔，缺少：'.implode('、', array_map(fn ($k) => "{$k}.csv", $missing)),
            ]);
        }

        return $parsed;
    }

    private function readCsv(string $path, string $key): array
    {
        [$plot, $year] = explode('_', $key);
        $contents = (string) file_get_contents($path);
        $encoding = mb_detect_encoding($contents, ['UTF-8', 'CP950', 'BIG-5'], true);
        if ($encoding === false) {
            throw ValidationException::withMessages(['files' => "{$key}.csv 無法辨識文字編碼，請另存為 UTF-8 或 Big5。"]);
        }
        if ($encoding !== 'UTF-8') {
            $contents = mb_convert_encoding($contents, 'UTF-8', $encoding);
        }
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);

        $header = array_map(fn ($h) => trim((string) $h), fgetcsv($handle, escape: '') ?: []);
        $columns = $this->mapHeader($header, $plot, (int) $year, $key);

        $rows = [];
        $line = 0;
        while (($values = fgetcsv($handle, escape: '')) !== false) {
            $line++;
            if (implode('', array_map('trim', array_map('strval', $values))) === '') {
                continue;
            }
            if (count($values) > count($columns)) {
                throw ValidationException::withMessages(['files' => "{$key}.csv 第 {$line} 列欄位數多於表頭。"]);
            }
            $row = [];
            foreach ($columns as $i => $column) {
                $value = $values[$i] ?? null;
                $row[$column] = $value === null || $value === '' ? null : $value;
            }
            if (($row['year'] ?? null) !== null && trim($row['year']) !== (string) $year) {
                throw ValidationException::withMessages(['files' => "{$key}.csv 第 {$line} 列 Year 為「{$row['year']}」，與檔名年度不符。"]);
            }
            $rows[] = ['source_row' => $line, 'values' => $row];
        }
        fclose($handle);

        if ($rows === []) {
            throw ValidationException::withMessages(['files' => "{$key}.csv 沒有資料列。"]);
        }

        return $rows;
    }

    /** 表頭須與該檔 raw 資料表的欄位及順序一致。 */
    private function mapHeader(array $header, string $plot, int $year, string $key): array
    {
        // 2026 年檔案的 Note2025／Note 2025 是預印的前次備註，不是當年度備註
        $columns = array_map(fn ($h) => $year === 2026 && str_replace(' ', '', $h) === 'Note2025'
            ? 'previous_note' : (self::RAW_COLUMNS[$h] ?? null), $header);
        $expected = array_values(array_diff(
            DB::connection(self::CONNECTION)->getSchemaBuilder()->getColumnListing(self::rawTable($plot, $year)),
            ['id', 'source_row', 'created_at', 'updated_at']
        ));

        if ($columns !== $expected) {
            $unknown = array_filter($header, fn ($h) => ! isset(self::RAW_COLUMNS[$h]));
            $detail = $unknown !== [] ? '無法辨識的欄名：'.implode('、', $unknown) : '欄位數量或順序與原始檔不同';
            throw ValidationException::withMessages(['files' => "{$key}.csv 表頭不符（{$detail}）。"]);
        }

        return $columns;
    }

    /** @return array<string, array<int, int>> 鍵為 Lan_2022，值為 source_row → raw id */
    private function replaceRaw(Connection $db, array $parsed): array
    {
        $now = now();
        $ids = [];
        foreach ($parsed as $key => $rows) {
            [$plot, $year] = explode('_', $key);
            $table = self::rawTable($plot, (int) $year);
            $db->table($table)->delete();
            foreach (array_chunk($rows, self::CHUNK) as $chunk) {
                $db->table($table)->insert(array_map(fn (array $row): array => [
                    'source_row' => $row['source_row'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ] + $row['values'], $chunk));
            }
            $ids[$key] = $db->table($table)->pluck('id', 'source_row')->all();
        }

        return $ids;
    }

    /** 不帶 raw id 時用於寫入前的檢查（個案修正無法套用、重複列等會在交易前中止）。 */
    private function clean(array $parsed, array $rawIds = []): array
    {
        $result = [];
        foreach (self::PLOTS as $plot) {
            $byYear = [];
            foreach (self::YEARS as $year) {
                $key = "{$plot}_{$year}";
                $byYear[$year] = array_map(fn (array $row): array => [
                    'raw_table' => self::rawTable($plot, $year),
                    'raw_id' => $rawIds[$key][$row['source_row']] ?? 0,
                    'values' => $row['values'],
                ], $parsed[$key]);
            }
            $result[$plot] = $this->cleaner->clean($plot, $byYear, $this->cases->forPlot($plot));
        }

        return $result;
    }

    private function replaceCleaned(Connection $db, array $cleaned): int
    {
        $db->table('cleaning_changes')->delete();
        $db->table('cleaned_rows')->delete();

        $now = now();
        $stamp = ['created_at' => $now, 'updated_at' => $now];
        $changeCount = 0;
        foreach ($cleaned as $result) {
            foreach (array_chunk($result['rows'], self::CHUNK) as $chunk) {
                $db->table('cleaned_rows')->insert(array_map(fn (array $row): array => $row['values'] + $stamp, $chunk));
            }
        }

        $ids = [];
        foreach ($db->table('cleaned_rows')->get(['id', 'plot_code', 'survey_year', 'tag', 'branch_no']) as $row) {
            $ids["{$row->plot_code}|{$row->survey_year}|{$row->tag}|{$row->branch_no}"] = $row->id;
        }

        $changes = [];
        foreach ($cleaned as $result) {
            foreach ($result['rows'] as $row) {
                $v = $row['values'];
                $id = $ids["{$v['plot_code']}|{$v['survey_year']}|{$v['tag']}|{$v['branch_no']}"];
                foreach ($row['changes'] as $change) {
                    $changes[] = ['cleaned_row_id' => $id] + $change + $stamp;
                }
            }
            foreach ($result['deleted'] as $change) {
                $changes[] = ['cleaned_row_id' => null] + $change + $stamp;
            }
        }
        foreach (array_chunk($changes, self::CHUNK) as $chunk) {
            $db->table('cleaning_changes')->insert($chunk);
            $changeCount += count($chunk);
        }

        return $changeCount;
    }

    /** 由 cleaned 重建植株、分枝與年度記錄。座標、樹種、POM19、DBH 取各年最多者，同數取較近年度。 */
    private function rebuildFormal(Connection $db, ?int $userId): array
    {
        $db->table('stem_records')->delete();
        $db->table('stems')->delete();
        $db->table('trees')->delete();

        $plots = $db->table('plots')->pluck('id', 'code')->all();
        $species = $this->speciesCodes();
        $now = now();
        $stamp = ['created_at' => $now, 'updated_at' => $now];

        $trees = [];
        foreach ($db->table('cleaned_rows')->orderBy('survey_year')->get() as $row) {
            $trees["{$row->plot_code}|{$row->tag}"][$row->branch_no][$row->survey_year] = (array) $row;
        }

        $treeCount = $stemCount = $recordCount = 0;
        foreach ($trees as $treeKey => $stems) {
            [$plot, $tag] = explode('|', $treeKey, 2);
            $rows = array_merge(...array_map('array_values', array_values($stems)));
            [$x1, $y1, $x2, $y2] = $this->mostCommon($rows, fn ($r) => [$r['x1'], $r['y1'], $r['x2'], $r['y2']])
                ?? [null, null, null, null];
            $name = $this->mostCommon($rows, fn ($r) => $r['species_name']);

            $treeId = $db->table('trees')->insertGetId([
                'plot_id' => $plots[$plot],
                'tag' => $tag,
                'x1' => $x1, 'y1' => $y1, 'x2' => $x2, 'y2' => $y2,
                'spcode' => $name === null ? null : ($species[$name] ?? null),
                'species_name' => $name,
            ] + $stamp);
            $treeCount++;

            ksort($stems);
            foreach ($stems as $branchNo => $records) {
                $records = array_values($records);
                $stemId = $db->table('stems')->insertGetId([
                    'tree_id' => $treeId,
                    'branch_no' => $branchNo,
                    'pom19' => $this->mostCommon($records, fn ($r) => $r['pom19']),
                    'dbh' => $this->mostCommon($records, fn ($r) => $r['dbh']),
                ] + $stamp);
                $stemCount++;

                $payload = array_map(fn (array $r): array => [
                    'stem_id' => $stemId,
                    'created_by' => $userId,
                ] + array_intersect_key($r, array_flip(self::RECORD_COLUMNS)) + $stamp, $records);
                $db->table('stem_records')->insert($payload);
                $recordCount += count($payload);
            }
        }

        return ['trees' => $treeCount, 'stems' => $stemCount, 'records' => $recordCount];
    }

    private const RECORD_COLUMNS = [
        'survey_year', 'whole_status', 'branch_status', 'living_length', 'stem_form', 'break_height', 'leaning',
        'abnormal_growth', 'branch_crown', 'leaf_crown', 'direct_light', 'climber_type', 'climber_cover',
        'crown_vine_cover', 'fungi', 'insect', 'note', 'survey_date', 'surveyor', 'recorder', 'photographer',
    ];

    /** 非 NULL 值中出現最多者；同數取較近年度（rows 依年度由舊到新）。 */
    private function mostCommon(array $rows, callable $value): mixed
    {
        $counts = [];
        $values = [];
        foreach ($rows as $index => $row) {
            $v = $value($row);
            if ($v === null || (is_array($v) && array_filter($v, fn ($x) => $x !== null) === [])) {
                continue;
            }
            $k = json_encode($v);
            $counts[$k] = ($counts[$k] ?? 0) + 1;
            $values[$k] = [$v, $row['survey_year']];
        }
        if ($counts === []) {
            return null;
        }
        uksort($counts, fn ($a, $b) => [$counts[$b], $values[$b][1]] <=> [$counts[$a], $values[$a][1]]);

        return $values[array_key_first($counts)][0];
    }

    /** 南仁山名錄中文名 → spcode；同名多碼者不連結。 */
    private function speciesCodes(): array
    {
        $codes = [];
        foreach (DB::connection('plant_catalog')->table('site_species')->where('site', 'nanjenshan')->get(['csp', 'spcode']) as $row) {
            $codes[trim((string) $row->csp)][] = $row->spcode;
        }

        return array_map(fn (array $c) => count(array_unique($c)) === 1 ? $c[0] : null, $codes);
    }

    /** 實際出現且對到名錄的物種建立研究連結；只新增，不刪除既有連結。 */
    private function linkResearchSpecies(Connection $db): int
    {
        $now = now();
        $rows = $db->table('trees')->whereNotNull('spcode')->distinct()->pluck('spcode')
            ->map(fn ($spcode) => [
                'site' => 'nanjenshan', 'spcode' => $spcode, 'research_code' => 'mortality',
                'created_at' => $now, 'updated_at' => $now,
            ])->all();

        return $rows === [] ? 0 : DB::connection('plant_catalog')->table('species_research_links')->insertOrIgnore($rows);
    }
}
