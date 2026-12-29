<?php

namespace App\Services\NjsMortality;

/** 檢核一個 TAG 的正式年度記錄，列出需人工判斷的問題（不讀寫資料庫）。 */
class RecordIssueDetector
{
    public const WHOLE_ALIVE = 'whole_alive_all_dead';

    public const WHOLE_MISMATCH = 'whole_branch_mismatch';

    public const INVALID_VALUE = 'invalid_value';

    public const FILLED = 'filled_values';

    /** 由清理紀錄列出、無法由目前資料重新檢核的問題。 */
    public const FROM_CLEANING = [self::INVALID_VALUE, self::FILLED];

    public const S_BREAK_ZERO = 's_break_zero';

    /** 問題代碼 → 顯示名稱，依清單順序排列。 */
    public const ISSUES = [
        self::WHOLE_ALIVE => '分枝全為 D／M，整株記 A',
        self::WHOLE_MISMATCH => '整株狀態與分枝不符',
        'status_invalid' => '存活狀態代碼不合',
        self::INVALID_VALUE => '原值無法存入，暫放備註',
        self::S_BREAK_ZERO => '主軸形態 S 的斷點記 0',
        'form_break_mismatch' => '主軸形態與斷點不符',
        'stem_form_invalid' => '主軸形態空白或代碼不合',
        'climber_mismatch' => '纏繞植物類別與覆蓋度不符',
        'leaf_over_branch' => '葉冠完整度大於枝冠完整度',
        'missing_observation' => '存活分枝的主要觀察欄空白',
        self::FILLED => '以其他年度資料補值，待確認',
    ];

    public const STEM_FORMS = ['S', 'B', 'U', 'P', 'U/B', 'P/B'];

    /** 纏繞植物類別的全部組合；比例高的在前，順序不同視為不同記錄。 */
    public const CLIMBER_TYPES = [
        'N', 'L', 'V', 'S', 'L/V', 'V/L', 'L/S', 'S/L', 'V/S', 'S/V',
        'L/V/S', 'L/S/V', 'V/L/S', 'V/S/L', 'S/L/V', 'S/V/L',
    ];

    private const REQUIRED = ['living_length', 'leaning', 'branch_crown', 'leaf_crown', 'direct_light'];

    /**
     * @param  list<array>  $rows  同一 TAG 的年度記錄，含 id、branch_no、survey_year 及觀察欄
     * @return list<array{record_id: int, issue: string, fields: list<string>}>
     */
    public function detect(array $rows): array
    {
        $issues = [];
        $years = [];
        foreach ($rows as $row) {
            $years[$row['survey_year']][] = $row;
            foreach ($this->rowIssues($row) as $issue => $fields) {
                $issues[] = ['record_id' => (int) $row['id'], 'issue' => $issue, 'fields' => $fields];
            }
        }

        foreach ($years as $yearRows) {
            $main = self::mainRow($yearRows);
            $dead = array_filter($yearRows, fn (array $r): bool => in_array(self::letter($r['branch_status']), ['D', 'M'], true));
            if (count($dead) === count($yearRows) && self::letter($main['whole_status']) === 'A' && ! self::hasLivingMark($main['note'])) {
                $issues[] = ['record_id' => (int) $main['id'], 'issue' => self::WHOLE_ALIVE, 'fields' => ['whole_status', 'branch_status', 'note']];
            }
            if ($this->conflictingBranches($yearRows) !== []) {
                $issues[] = ['record_id' => (int) $main['id'], 'issue' => self::WHOLE_MISMATCH, 'fields' => ['whole_status', 'branch_status']];
            }
        }

        return $issues;
    }

    /**
     * 整株記 D／M 而仍為 A 的分枝。D 與 M 視為相同，不互相檢核；整株記 A 者另由 WHOLE_ALIVE 檢核。
     *
     * @param  list<array>  $yearRows  同一 TAG 同年度的年度記錄
     * @return list<array>
     */
    public function conflictingBranches(array $yearRows): array
    {
        $wholes = array_map(fn (array $r): string => self::letter($r['whole_status']), $yearRows);

        return array_intersect(['D', 'M'], $wholes) === [] ? []
            : array_values(array_filter($yearRows, fn (array $r): bool => self::letter($r['branch_status']) === 'A'));
    }

    /** 主幹為 b = 0；沒有 b = 0 者以編號最小的分枝代替。 */
    public static function mainRow(array $yearRows): array
    {
        usort($yearRows, fn (array $a, array $b): int => $a['branch_no'] <=> $b['branch_no']);

        return $yearRows[0];
    }

    /** 備註有「A<1」：仍有存活萌蘗或其他存活部分，但 DBH 未達 1 cm。 */
    public static function hasLivingMark(?string $note): bool
    {
        return preg_match('/A\s*[<＜]\s*1(?![\d.])/iu', (string) $note) === 1;
    }

    /** 存活狀態的字母（A、D、M）；其他值為空字串。 */
    public static function letter(?string $status): string
    {
        return preg_match('/^(A|[DM]\d*)$/', (string) $status) === 1 ? $status[0] : '';
    }

    /** @return array<string, list<string>> 問題代碼 → 相關欄位 */
    private function rowIssues(array $row): array
    {
        $issues = [];
        $statuses = array_values(array_filter(['whole_status', 'branch_status'], fn (string $f): bool => self::letter($row[$f]) === ''));
        if ($statuses !== []) {
            $issues['status_invalid'] = $statuses;
        }
        if (self::letter($row['branch_status']) !== 'A') {
            return $issues; // D／M 分枝保留的觀察值不檢核
        }

        $form = $row['stem_form'];
        $break = $row['break_height'];
        if (! in_array($form, self::STEM_FORMS, true)) {
            $issues['stem_form_invalid'] = ['stem_form'];
        } elseif ($form === 'S' && $break !== null && (float) $break == 0) {
            $issues[self::S_BREAK_ZERO] = ['stem_form', 'break_height'];
        } elseif (in_array($form, ['S', 'P', 'U'], true) !== ($break === null)) {
            $issues['form_break_mismatch'] = ['stem_form', 'break_height'];
        }

        $climber = $row['climber_type'];
        $covered = $row['climber_cover'] !== null && (int) $row['climber_cover'] > 0;
        $validClimber = in_array($climber, self::CLIMBER_TYPES, true);
        if (! $validClimber || ($climber === 'N') === $covered) {
            $issues['climber_mismatch'] = ['climber_type', 'climber_cover'];
        }

        if ($row['leaf_crown'] !== null && $row['branch_crown'] !== null && (int) $row['leaf_crown'] > (int) $row['branch_crown']) {
            $issues['leaf_over_branch'] = ['branch_crown', 'leaf_crown'];
        }

        $missing = array_values(array_filter(self::REQUIRED, fn (string $f): bool => $row[$f] === null));
        if ($missing !== []) {
            $issues['missing_observation'] = $missing;
        }

        return $issues;
    }
}
