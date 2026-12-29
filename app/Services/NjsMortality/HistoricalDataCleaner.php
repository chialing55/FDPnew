<?php

namespace App\Services\NjsMortality;

use Illuminate\Validation\ValidationException;

/**
 * 南仁山樹木健康歷史資料（2022–2026）由 raw 產生 cleaned：先套用個案修正，再執行清理規則。
 * 規則見 docs/data-management/research/nanjenshan/mortality/field-definitions.md#歷史資料清理規則20222026。
 *
 * 只處理陣列，不讀寫資料庫。每筆修改記錄於該列的 changes，供寫入 cleaning_changes。
 */
class HistoricalDataCleaner
{
    /** 分枝觀察欄位（raw 欄名）；復活時以復活當年補值，D／M 分枝未調查者轉為 NULL。 */
    public const OBSERVATIONS = [
        'living_length', 'stem_form', 'break_height', 'leaning', 'abnormal_growth', 'branch_crown',
        'leaf_crown', 'light', 'climber', 'climber_cover', 'crown_vine', 'fungi',
    ];

    /** raw 欄名 → cleaned 欄名；未列者同名。 */
    private const CLEANED_COLUMNS = [
        'name' => 'species_name', 'light' => 'direct_light', 'climber' => 'climber_type',
        'crown_vine' => 'crown_vine_cover',
    ];

    /** cleaned 使用的 raw 欄位。 */
    private const FIELDS = [
        'x1', 'y1', 'x2', 'y2', 'name', 'pom19', 'dbh', 'whole_status', 'branch_status',
        ...self::OBSERVATIONS,
        'insect', 'note', 'survey_date', 'surveyor', 'recorder', 'photographer',
    ];

    /** 欄位型態：[型態, 最小, 最大]；字串為 [string, 長度]；小數為 [decimal, 最小, 最大, 小數位數]。 */
    private const TYPES = [
        'x1' => ['int', 0, 65535], 'y1' => ['int', 0, 65535], 'x2' => ['int', 0, 255], 'y2' => ['int', 0, 255],
        'name' => ['string', 50], 'pom19' => ['int', 0, 65535], 'dbh' => ['decimal', 0, 99999.9, 1],
        'whole_status' => ['string', 4], 'branch_status' => ['string', 4],
        'living_length' => ['decimal', 0, 999.99, 2], 'stem_form' => ['string', 5], 'break_height' => ['decimal', 0, 999.99, 2],
        'leaning' => ['int', 0, 65535], 'abnormal_growth' => ['int', 0, 255], 'branch_crown' => ['int', 0, 255],
        'leaf_crown' => ['int', 0, 255], 'light' => ['int', 0, 255], 'climber' => ['string', 10],
        'climber_cover' => ['int', 0, 255], 'crown_vine' => ['int', 0, 255], 'fungi' => ['int', 0, 1],
        'insect' => ['int', 0, 1], 'note' => ['text'], 'survey_date' => ['date'],
        'surveyor' => ['string', 100], 'recorder' => ['string', 100], 'photographer' => ['string', 100],
    ];

    /** 備註中使用的欄位名稱（調查欄位說明的正式欄名）。 */
    public const LABELS = [
        'x1' => 'X1', 'y1' => 'Y1', 'x2' => 'X2', 'y2' => 'Y2', 'name' => '樹種', 'pom19' => 'POM19', 'dbh' => 'DBH',
        'whole_status' => '整株存活狀態', 'branch_status' => '分枝存活狀態', 'living_length' => '分枝存活長度',
        'stem_form' => '主軸形態', 'break_height' => '主軸斷點離樹基距離', 'leaning' => '主軸偏斜',
        'abnormal_growth' => '異常增生度', 'branch_crown' => '枝冠完整度', 'leaf_crown' => '葉冠完整度',
        'light' => '葉冠直射光照度', 'climber' => '纏繞植物類別', 'climber_cover' => '纏繞植物覆蓋度',
        'crown_vine' => '樹冠被藤覆蓋度', 'fungi' => '真菌感染有無', 'insect' => '昆蟲感染有無', 'note' => '備註',
        'survey_date' => '調查日期', 'surveyor' => '調查者', 'recorder' => '紀錄者', 'photographer' => '拍照者',
    ];

    /** 主軸形態組合與變化寫法的轉換；值為 [新值, 是否將原寫法移入備註]。 */
    private const STEM_FORMS = [
        'B/U' => ['U/B', false], 'B/P' => ['P/B', false], 'P/S' => ['P', false], 'S/P' => ['P', false],
        'U/S' => ['U', false], 'B->S' => ['S', true], 'S->B' => ['B', true],
    ];

    /** 空值記號，轉為 NULL 不列為修改。 */
    private const BLANKS = ['', '-', 'NA', 'N/A'];

    private array $rows = [];

    private array $deleted = [];

    /**
     * @param  string  $plot  Lan 或 NanI
     * @param  array<int, list<array{raw_table: string, raw_id: int, values: array<string, ?string>}>>  $rawByYear
     * @param  list<array>  $cases  個案修正（CaseCorrections::forPlot）
     * @return array{rows: list<array>, deleted: list<array>}
     */
    public function clean(string $plot, array $rawByYear, array $cases): array
    {
        $this->rows = [];
        $this->deleted = [];

        ksort($rawByYear);
        foreach ($rawByYear as $year => $rows) {
            foreach ($rows as $row) {
                $values = $row['values'];
                $tag = trim((string) ($values['tag'] ?? ''));
                $branch = trim((string) ($values['b'] ?? ''));
                $key = $this->key($year, $tag, $branch);
                if (isset($this->rows[$key])) {
                    throw ValidationException::withMessages([
                        'files' => "{$plot} {$year} 年 TAG {$tag}-{$branch} 重複出現。",
                    ]);
                }
                $values['dbh'] = ($values['dbh'] ?? null) ?? ($values['d19'] ?? null);
                $this->rows[$key] = [
                    'plot_code' => $plot,
                    'survey_year' => (int) $year,
                    'tag' => $tag,
                    'branch_no' => $branch,
                    'raw_table' => $row['raw_table'],
                    'raw_id' => $row['raw_id'],
                    'values' => $this->normalizeTokens($values),
                    'changes' => [],
                ];
            }
        }

        $this->applyCases($plot, $cases);
        ksort($this->rows, SORT_NATURAL);

        $this->convertStemForms();
        $this->convertPresence();
        $this->convertNumericClimbers();
        $this->reviveEarlierRecords();
        $this->unifyWholeStatus();
        $this->recountStatuses();
        $this->clear2022CrownVine();
        $this->clearUnsurveyedDeadBranches();
        $this->clearUprootedBreakHeight();
        $this->convertProstrateWithSmallLeaning();
        $this->clear2022StandingBreakHeight();

        $rows = [];
        foreach ($this->rows as $key => $row) {
            $rows[] = $this->toCleaned($key, $row);
        }

        return ['rows' => $rows, 'deleted' => $this->deleted];
    }

    /** 與資料整理程式 build_base.norm 相同：去除首尾空白，小數去除多餘的 0。 */
    public static function norm(?string $value): string
    {
        $value = trim((string) $value);
        if (preg_match('/^-?\d+\.\d+$/', $value)) {
            $value = rtrim(rtrim(sprintf('%.4f', (float) $value), '0'), '.');
        }

        return $value;
    }

    private function normalizeTokens(array $values): array
    {
        $out = [];
        foreach (self::FIELDS as $field) {
            $value = self::norm($values[$field] ?? null);
            if (in_array($field, ['whole_status', 'branch_status', 'stem_form', 'climber'], true)) {
                $value = strtoupper(str_replace(' ', '', $value));
            }
            $blank = in_array(strtoupper($value), self::BLANKS, true)
                || ($field === 'break_height' && strtoupper($value) === 'N');
            if ($field === 'note' && $value === '0') {
                $value = ''; // 備註只記 0 代表無備註
            }
            $out[$field] = $blank && ! in_array($field, ['note', 'surveyor', 'recorder', 'photographer'], true) ? null
                : ($value === '' ? null : $value);
        }

        return $out;
    }

    private function applyCases(string $plot, array $cases): void
    {
        $missing = [];
        foreach ($cases as $case) {
            $key = $this->key($case['year'], $case['tag'], (string) $case['b']);
            $label = "{$plot} {$case['year']} {$case['tag']}-{$case['b']}";
            $action = $case['action'];

            if ($action === 'insert') {
                if (isset($this->rows[$key])) {
                    $missing[] = "{$label} 已存在，無法補建";

                    continue;
                }
                $this->rows[$key] = [
                    'plot_code' => $plot,
                    'survey_year' => (int) $case['year'],
                    'tag' => $case['tag'],
                    'branch_no' => (string) $case['b'],
                    'raw_table' => null,
                    'raw_id' => null,
                    'values' => $this->normalizeTokens($case['values']),
                    'changes' => [],
                ];
                $this->log($key, 'row', null, null, 'case', $case['code'], $case['reason'] ?? '補建列');

                continue;
            }

            if (! isset($this->rows[$key])) {
                $missing[] = "{$label} 找不到資料列";

                continue;
            }

            if ($action === 'delete') {
                $row = $this->rows[$key];
                $this->deleted[] = $this->changeRecord($row, 'row', null, null, 'case', $case['code'], $case['reason'] ?? '刪除列');
                unset($this->rows[$key]);

                continue;
            }

            $field = $case['field'];
            $current = $this->rows[$key]['values'][$field] ?? null;
            if (array_key_exists('old', $case) && ! $this->sameValue($field, $current, $case['old'])) {
                $missing[] = "{$label} {$field} 目前為「{$current}」，個案修正預期為「{$case['old']}」";

                continue;
            }

            if ($action === 'append_note') {
                $this->appendNote($key, $case['value'], 'case', $case['code'], $case['reason'] ?? null);
            } else {
                $value = $this->normalizeTokens([$field => $case['value']])[$field] ?? null;
                $this->set($key, $field, $value, 'case', $case['code'], $case['reason'] ?? null);
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'files' => "{$plot} 個案修正有 ".count($missing).' 筆無法套用：'.implode('；', array_slice($missing, 0, 10)),
            ]);
        }
    }

    private function convertStemForms(): void
    {
        foreach ($this->rows as $key => $row) {
            $form = $row['values']['stem_form'];
            if (! isset(self::STEM_FORMS[$form])) {
                continue;
            }
            [$new, $moveToNote] = self::STEM_FORMS[$form];
            $this->set($key, 'stem_form', $new, 'rule', 'stem_form_combo', '主軸形態組合統一寫法');
            if ($moveToNote) {
                $this->appendNote($key, "原主軸形態記 {$form}", 'rule', 'stem_form_combo', '變化寫法移入備註');
            }
        }
    }

    /** 2022–2024 真菌為感染度，轉為有無；2025 年起真菌、昆蟲記大於 1 的數字者改為 1。 */
    private function convertPresence(): void
    {
        foreach ($this->rows as $key => $row) {
            foreach (['fungi', 'insect'] as $field) {
                $value = $row['values'][$field];
                if (! is_numeric($value)) {
                    continue;
                }
                if ($field === 'fungi' && $row['survey_year'] <= 2024) {
                    $this->set($key, $field, (float) $value > 0 ? '1' : '0', 'rule', 'fungi_degree', '真菌感染度轉為有無');
                } elseif ((float) $value > 1) {
                    $this->set($key, $field, '1', 'rule', 'presence_over_1', '有無欄記大於 1 的數字改為 1');
                    $this->appendNote($key, '原'.self::LABELS[$field]."記 {$value}", 'rule', 'presence_over_1', null);
                }
            }
        }
    }

    private function convertNumericClimbers(): void
    {
        foreach ($this->rows as $key => $row) {
            $values = $row['values'];
            if (in_array($this->letter($values['branch_status']), ['D', 'M'], true)) {
                continue; // D／M 分枝的 0 由 clearUnsurveyedDeadBranches 依整列判斷
            }
            if (is_numeric($values['climber']) && is_numeric($values['climber_cover']) && (float) $values['climber_cover'] == 0) {
                $this->set($key, 'climber', 'N', 'rule', 'climber_numeric', '纏繞植物類別記數字且覆蓋度為 0');
            }
        }
    }

    /**
     * 復活：之後出現 A 時，之前連續的 D／M 改為 A。分枝觀察值以復活當年補值；
     * 整株須復活當年有分枝為 A（以套用規則前的分枝狀態判斷）。
     */
    private function reviveEarlierRecords(): void
    {
        $alive = [];
        foreach ($this->rows as $row) {
            if ($this->letter($row['values']['branch_status']) === 'A') {
                $alive[$row['survey_year'].'|'.$row['tag']] = true;
            }
        }

        foreach (['branch_status', 'whole_status'] as $level) {
            foreach ($this->stemSequences() as $keys) {
                foreach ($keys as $i => $key) {
                    $row = $this->rows[$key];
                    if ($this->letter($row['values'][$level]) !== 'A') {
                        continue;
                    }
                    if ($level === 'whole_status' && ! isset($alive[$row['survey_year'].'|'.$row['tag']])) {
                        continue;
                    }
                    for ($j = $i - 1; $j >= 0; $j--) {
                        $previousKey = $keys[$j];
                        $old = $this->rows[$previousKey]['values'][$level];
                        if (! in_array($this->letter($old), ['D', 'M'], true)) {
                            break;
                        }
                        $reason = "依 {$row['survey_year']} 年存活改為 A";
                        $this->set($previousKey, $level, 'A', 'rule', 'revival', $reason);
                        $this->appendNote($previousKey, '原'.self::LABELS[$level]."記 {$old}，{$reason}", 'rule', 'revival', null);
                        if ($level === 'branch_status') {
                            foreach (self::OBSERVATIONS as $field) {
                                $this->set($previousKey, $field, $row['values'][$field], 'rule', 'revival_fill', "以 {$row['survey_year']} 年觀察值補值");
                            }
                        }
                    }
                }
            }
        }
    }

    /** 有分枝為 A 者整株為 A；同 TAG 同年度整株狀態不一致時依分枝統一。各列一致者不修改：D 與 M 視為相同；都記 A 而分枝全為 D／M 者留待逐筆判斷。 */
    private function unifyWholeStatus(): void
    {
        $groups = [];
        foreach ($this->rows as $key => $row) {
            $groups[$row['survey_year'].'|'.$row['tag']][] = $key;
        }

        foreach ($groups as $keys) {
            $branches = [];
            $wholes = [];
            foreach ($keys as $key) {
                $branches[$this->letter($this->rows[$key]['values']['branch_status'])] = true;
                $wholes[$this->letter($this->rows[$key]['values']['whole_status'])] = true;
            }
            if (! isset($branches['A']) && count($wholes) < 2) {
                continue;
            }
            $whole = isset($branches['A']) ? 'A' : (isset($branches['D']) ? 'D' : 'M');
            foreach ($keys as $key) {
                if ($this->letter($this->rows[$key]['values']['whole_status']) !== $whole) {
                    $this->set($key, 'whole_status', $whole, 'rule', 'whole_from_branch', '整株狀態依分枝狀態統一');
                }
            }
        }
    }

    /** 存活狀態次數依同一 TAG-b 歷年記錄重算為連續次數；2022 年已有次數者沿用。 */
    private function recountStatuses(): void
    {
        foreach (['whole_status', 'branch_status'] as $level) {
            foreach ($this->stemSequences() as $keys) {
                $count = 0;
                foreach ($keys as $key) {
                    $row = $this->rows[$key];
                    if (! preg_match('/^([DM])(\d*)$/', (string) $row['values'][$level], $match)) {
                        $count = 0;

                        continue;
                    }
                    $count = $count === 0
                        ? ($row['survey_year'] === 2022 && $match[2] !== '' ? (int) $match[2] : 1)
                        : $count + 1;
                    $this->set($key, $level, $match[1].$count, 'rule', 'status_count', '存活狀態次數重算');
                }
            }
        }
    }

    /**
     * D／M 分枝看整列判斷：觀察欄只有 0、空值、待查記號 999 或纏繞植物類別 N 者視為未調查，整列（含昆蟲）轉為 NULL；
     * 有任何其他記錄者整列保留原值，包含 0 與 N。
     */
    private function clearUnsurveyedDeadBranches(): void
    {
        foreach ($this->rows as $key => $row) {
            $values = $row['values'];
            if (! in_array($this->letter($values['branch_status']), ['D', 'M'], true)) {
                continue;
            }
            if ($this->hasObservation($values)) {
                if (is_numeric($values['climber']) && is_numeric($values['climber_cover']) && (float) $values['climber_cover'] == 0) {
                    $this->set($key, 'climber', 'N', 'rule', 'climber_numeric', '纏繞植物類別記數字且覆蓋度為 0');
                }

                continue;
            }
            foreach ([...self::OBSERVATIONS, 'insect'] as $field) {
                if ($values[$field] !== null) {
                    $this->set($key, $field, null, 'rule', 'dead_obs_zero', '分枝 D／M 且整列無實際記錄，視為未調查');
                }
            }
        }
    }

    private function hasObservation(array $values): bool
    {
        foreach ([...self::OBSERVATIONS, 'insect'] as $field) {
            $value = $values[$field];
            if ($value === null || ($field === 'climber' && $value === 'N') || (is_numeric($value) && in_array((float) $value, [0.0, 999.0], true))) {
                continue; // 999 為待查記號，不算實際記錄
            }

            return true;
        }

        return false;
    }

    private function clear2022CrownVine(): void
    {
        foreach ($this->rows as $key => $row) {
            if ($row['survey_year'] === 2022) {
                $this->set($key, 'crown_vine', null, 'rule', 'crown_vine_2022', '2022 年調查表無此欄');
            }
        }
    }

    private function clearUprootedBreakHeight(): void
    {
        foreach ($this->rows as $key => $row) {
            if ($row['values']['stem_form'] === 'U' && is_numeric($row['values']['break_height'])
                && (float) $row['values']['break_height'] == 0) {
                $this->set($key, 'break_height', null, 'rule', 'uprooted_break_none', '主軸形態 U 的斷點距離記 N');
            }
        }
    }

    private function convertProstrateWithSmallLeaning(): void
    {
        foreach ($this->rows as $key => $row) {
            $form = $row['values']['stem_form'];
            $leaning = $row['values']['leaning'];
            if (! in_array($form, ['P', 'P/B'], true) || ! is_numeric($leaning) || (float) $leaning >= 50) {
                continue;
            }
            $this->set($key, 'stem_form', $form === 'P' ? 'S' : 'B', 'rule', 'prostrate_leaning', '倒伏而偏斜小於 50°');
            $this->appendNote($key, '根露出', 'rule', 'prostrate_leaning', null);
        }
    }

    /** 2022 年 S 的斷點記 0 多為「沒有斷點」的寫法：該分枝歷年都沒有斷折（B、U/B、P/B）者改為空白，其餘逐筆判斷。 */
    private function clear2022StandingBreakHeight(): void
    {
        foreach ($this->stemSequences() as $keys) {
            $values = $this->rows[$keys[0]]['values'];
            if ($this->rows[$keys[0]]['survey_year'] !== 2022 || $this->letter($values['branch_status']) !== 'A'
                || $values['stem_form'] !== 'S' || ! is_numeric($values['break_height']) || (float) $values['break_height'] != 0) {
                continue;
            }
            foreach ($keys as $key) {
                if (str_contains((string) $this->rows[$key]['values']['stem_form'], 'B')) {
                    continue 2;
                }
            }
            $this->set($keys[0], 'break_height', null, 'rule', 's_break_none_2022', '2022 年主軸形態 S 的斷點記 0，歷年無斷折');
        }
    }

    /** 轉為 cleaned 欄位型態；無法存入欄位型態的值改為 NULL，原值移入備註。 */
    private function toCleaned(string $key, array $row): array
    {
        $plot = $row['plot_code'];
        if (! preg_match('/^\d+$/', $row['branch_no']) || $row['tag'] === '') {
            throw ValidationException::withMessages([
                'files' => "{$plot} {$row['survey_year']} 年有 TAG 或 b 無效的資料列（TAG「{$row['tag']}」、b「{$row['branch_no']}」）。",
            ]);
        }

        foreach (self::FIELDS as $field) {
            $value = $this->rows[$key]['values'][$field];
            if ($value === null) {
                continue;
            }
            [$converted, $valid, $code] = $this->convert($field, $value);
            if ($valid) {
                if ($converted !== $value && $code !== null) {
                    $this->set($key, $field, $converted, 'rule', $code, $code === 'roc_date' ? '民國年轉為西元' : '日期格式統一');
                }

                continue;
            }
            $this->set($key, $field, null, 'rule', 'invalid_to_note', '無法存入欄位型態，原值移入備註');
            $this->appendNote($key, '原'.self::LABELS[$field]."記 {$value}", 'rule', 'invalid_to_note', null);
        }

        $row = $this->rows[$key];
        $cleaned = [
            'raw_table' => $row['raw_table'],
            'raw_id' => $row['raw_id'],
            'plot_code' => $plot,
            'survey_year' => $row['survey_year'],
            'tag' => $row['tag'],
            'branch_no' => (int) $row['branch_no'],
        ];
        foreach (self::FIELDS as $field) {
            $cleaned[self::CLEANED_COLUMNS[$field] ?? $field] = $row['values'][$field];
        }

        return ['values' => $cleaned, 'changes' => $row['changes']];
    }

    /** @return array{0: ?string, 1: bool, 2: ?string} [轉換後的值, 是否有效, 轉換規則代碼] */
    private function convert(string $field, string $value): array
    {
        $type = self::TYPES[$field];

        return match ($type[0]) {
            'int' => [$value, preg_match('/^\d+$/', $value) === 1 && (int) $value >= $type[1] && (int) $value <= $type[2], null],
            'decimal' => [$value, preg_match('/^\d+(\.\d{1,'.$type[3].'})?$/', $value) === 1 && (float) $value <= $type[2], null],
            'string' => [$value, mb_strlen($value) <= $type[1], null],
            'date' => $this->convertDate($value),
            default => [$value, true, null],
        };
    }

    /** 調查日期：西元 YYYY-MM-DD、YYYY/M/D；民國 YYY/M/D、YYY.M.D、YYYMMDD 轉為西元。 */
    private function convertDate(string $value): array
    {
        if (preg_match('/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/', $value, $m)) {
            [$year, $month, $day, $code] = [(int) $m[1], (int) $m[2], (int) $m[3], null];
        } elseif (preg_match('/^(\d{2,3})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/', $value, $m)
            || preg_match('/^(\d{3})(\d{2})(\d{2})$/', $value, $m)) {
            [$year, $month, $day, $code] = [(int) $m[1] + 1911, (int) $m[2], (int) $m[3], 'roc_date'];
        } else {
            return [$value, false, null];
        }

        if (! checkdate($month, $day, $year)) {
            return [$value, false, null];
        }

        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);

        return [$date, true, $date === $value ? null : ($code ?? 'date_format')];
    }

    /** @return list<list<string>> 每個 TAG-b 依年度排序的列鍵 */
    private function stemSequences(): array
    {
        $sequences = [];
        foreach ($this->rows as $key => $row) {
            $sequences[$row['tag'].'|'.$row['branch_no']][$row['survey_year']] = $key;
        }

        return array_map(function (array $keys): array {
            ksort($keys);

            return array_values($keys);
        }, array_values($sequences));
    }

    private function set(string $key, string $field, ?string $value, string $type, string $code, ?string $reason): void
    {
        $old = $this->rows[$key]['values'][$field];
        if ($old === $value) {
            return;
        }
        $this->rows[$key]['values'][$field] = $value;
        $this->log($key, $field, $old, $value, $type, $code, $reason);
    }

    /** 系統加上的備註以 [] 括住，與調查者的備註區分。 */
    private function appendNote(string $key, string $text, string $type, string $code, ?string $reason): void
    {
        $old = $this->rows[$key]['values']['note'];
        $text = "[{$text}]";
        $this->set($key, 'note', $old === null || $old === '' ? $text : "{$old}；{$text}", $type, $code, $reason);
    }

    private function log(string $key, string $field, ?string $old, ?string $new, string $type, string $code, ?string $reason): void
    {
        $this->rows[$key]['changes'][] = $this->changeRecord($this->rows[$key], $field, $old, $new, $type, $code, $reason);
    }

    private function changeRecord(array $row, string $field, ?string $old, ?string $new, string $type, string $code, ?string $reason): array
    {
        return [
            'raw_table' => $row['raw_table'],
            'raw_id' => $row['raw_id'],
            'plot_code' => $row['plot_code'],
            'survey_year' => $row['survey_year'],
            'tag' => $row['tag'],
            'branch_no' => (int) $row['branch_no'],
            'field' => $field === 'row' ? 'row' : (self::CLEANED_COLUMNS[$field] ?? $field),
            'old_value' => $old,
            'new_value' => $new,
            'change_type' => $type,
            'code' => $code,
            'reason' => $reason,
        ];
    }

    private function sameValue(string $field, ?string $current, ?string $expected): bool
    {
        $normalize = function (?string $value) use ($field): string {
            $value = strtoupper(str_replace(' ', '', self::norm($value)));

            return in_array($value, self::BLANKS, true) || ($field === 'break_height' && $value === 'N')
                || ($field === 'note' && $value === '0') ? '' : $value;
        };

        return $normalize($current) === $normalize($expected);
    }

    private function letter(?string $status): string
    {
        $letter = strtoupper(substr((string) $status, 0, 1));

        return in_array($letter, ['A', 'D', 'M'], true) ? $letter : (string) $status;
    }

    private function key(int|string $year, string $tag, string $branch): string
    {
        return "{$year}|{$tag}|{$branch}";
    }
}
