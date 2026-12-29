<?php

namespace App\Services\NjsMortality;

use Illuminate\Support\Facades\DB;

/** 正式年度記錄的修改：以一個 TAG 的歷年資料為單位驗證、自動計算存活狀態並保存修改紀錄。 */
class RecordEditService
{
    /** 可修改欄位 → 顯示名稱，依表格順序。 */
    public const FIELDS = [
        'whole_status' => '整株存活狀態', 'branch_status' => '分枝存活狀態', 'living_length' => '分枝存活長度',
        'stem_form' => '主軸形態', 'break_height' => '主軸斷點離樹基距離', 'leaning' => '主軸偏斜',
        'abnormal_growth' => '異常增生度', 'branch_crown' => '枝冠完整度', 'leaf_crown' => '葉冠完整度',
        'direct_light' => '葉冠直射光照度', 'climber_type' => '纏繞植物類別', 'climber_cover' => '纏繞植物覆蓋度',
        'crown_vine_cover' => '樹冠被藤覆蓋度', 'fungi' => '真菌感染有無', 'insect' => '昆蟲感染有無', 'note' => '備註',
    ];

    private const DECIMALS = ['living_length' => 25, 'break_height' => 25];

    /** 整數欄位 → 上限。 */
    private const INTEGERS = [
        'leaning' => 180, 'abnormal_growth' => 100, 'branch_crown' => 100, 'leaf_crown' => 100, 'direct_light' => 100,
        'climber_cover' => 100, 'crown_vine_cover' => 100, 'fungi' => 1, 'insect' => 1,
    ];

    private const STATUSES = ['whole_status', 'branch_status'];

    public function __construct(private RecordIssueDetector $detector) {}

    /** @return list<array> 依分枝、年度排列；數值不補 0 */
    public function rows(int $treeId, bool $lock = false): array
    {
        $db = DB::connection(HistoricalImportService::CONNECTION);

        return ReviewListService::recordQuery($db)->where('t.id', $treeId)
            ->orderBy('s.branch_no')->orderBy('r.survey_year')
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->get()->map(function (object $record): array {
                $row = ['id' => (int) $record->id, 'stem_id' => (int) $record->stem_id, 'survey_year' => (int) $record->survey_year,
                    'branch_no' => (int) $record->branch_no, 'dbh' => self::text($record->dbh, true)];
                foreach (array_keys(self::FIELDS) as $field) {
                    $row[$field] = self::text($record->{$field}, isset(self::DECIMALS[$field]));
                }

                return $row;
            })->all();
    }

    /** 載入時的內容版本，儲存時比對，避免覆蓋他人的修改。 */
    public static function version(array $rows): string
    {
        return md5(json_encode($rows));
    }

    /**
     * @param  list<array>  $submitted  畫面送出的資料列（只採用 id 與可修改欄位）
     * @return array{ok: bool, message: string, errors?: list<array>, cascades?: list<string>, changed?: int, auto?: int}
     */
    public function save(int $treeId, array $submitted, string $version, string $source, bool $confirmed, ?int $userId): array
    {
        $db = DB::connection(HistoricalImportService::CONNECTION);

        return $db->transaction(function () use ($db, $treeId, $submitted, $version, $source, $confirmed, $userId): array {
            $original = $this->rows($treeId, true);
            if (self::version($original) !== $version) {
                return ['ok' => false, 'message' => '資料已被其他人修改，請重新載入後再修改；目前輸入內容仍保留在畫面上。'];
            }

            [$edited, $errors] = $this->applyInput($original, $submitted);
            if ($errors === []) {
                [$final, $errors] = $this->calculateStatuses($original, $edited);
            }
            if ($errors !== []) {
                return ['ok' => false, 'message' => '資料有誤，尚未儲存：'.implode('；', array_unique(array_column($errors, 'message'))), 'errors' => $errors];
            }

            $changes = [];
            $cascades = [];
            foreach ($final as $i => $row) {
                foreach (array_keys(self::FIELDS) as $field) {
                    if ($row[$field] === $original[$i][$field]) {
                        continue;
                    }
                    $auto = in_array($field, self::STATUSES, true) && $edited[$i][$field] === $original[$i][$field];
                    $changes[$row['id']][$field] = [$original[$i][$field], $row[$field], $auto];
                    if ($auto) {
                        $cascades[] = "{$row['survey_year']} 年分枝 {$row['branch_no']}：".self::FIELDS[$field].' '
                            .($original[$i][$field] ?? '空白').' → '.($row[$field] ?? '空白');
                    }
                }
            }
            if ($changes === []) {
                return ['ok' => true, 'message' => '沒有需要儲存的修改。', 'changed' => 0, 'auto' => 0];
            }
            if ($cascades !== [] && ! $confirmed) {
                return ['ok' => false, 'message' => '存活狀態會連動修改其他資料，確認後才會儲存。', 'cascades' => $cascades];
            }

            $now = now();
            $log = [];
            foreach ($changes as $id => $fields) {
                $db->table('stem_records')->where('id', $id)
                    ->update(array_map(fn (array $c): ?string => $c[1], $fields) + ['updated_by' => $userId, 'updated_at' => $now]);
                foreach ($fields as $field => [$old, $new, $auto]) {
                    $log[] = ['stem_record_id' => $id, 'field' => $field, 'old_value' => $old, 'new_value' => $new, 'source' => $source,
                        'is_auto' => $auto, 'changed_by' => $userId, 'created_at' => $now, 'updated_at' => $now];
                }
            }
            $db->table('record_changes')->insert($log);
            $this->refreshIssues($original, $final);

            return ['ok' => true, 'message' => '', 'changed' => count($log), 'auto' => count($cascades)];
        });
    }

    /** @return array{0: list<array>, 1: list<array>} [套用輸入後的資料列, 錯誤] */
    private function applyInput(array $original, array $submitted): array
    {
        $index = array_flip(array_column($original, 'id'));
        $positions = [];
        $errors = [];
        foreach (array_values($submitted) as $position => $input) {
            $i = $index[(int) ($input['id'] ?? 0)] ?? null;
            if ($i === null) {
                return [$original, [['row' => $position, 'field' => '', 'message' => '資料列不屬於目前的編號']]];
            }
            $positions[$i] = $position;
            foreach (self::FIELDS as $field => $label) {
                if (! array_key_exists($field, $input)) {
                    continue;
                }
                $value = $this->normalize($field, $input[$field]);
                if ($value === $original[$i][$field]) {
                    continue; // 沒有修改的歷史值不重新驗證
                }
                $message = $this->invalidMessage($field, $value);
                if ($message !== null) {
                    $errors[] = ['row' => $position, 'field' => $field, 'message' => "{$original[$i]['survey_year']} 年分枝 {$original[$i]['branch_no']} {$label}{$message}"];
                }
                $original[$i][$field] = $value;
            }
        }

        return [$original, $errors];
    }

    private function normalize(string $field, mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($field === 'note') {
            return $value === '' ? null : $value;
        }
        $value = strtoupper(str_replace(' ', '', $value));
        if (in_array($value, ['', '-', 'NA'], true) || ($field === 'break_height' && $value === 'N')) {
            return null;
        }

        return is_numeric($value) && (isset(self::DECIMALS[$field]) || isset(self::INTEGERS[$field])) ? self::text($value, true) : $value;
    }

    private function invalidMessage(string $field, ?string $value): ?string
    {
        if (in_array($field, self::STATUSES, true)) {
            return preg_match('/^(A|[DM]\d{0,2})$/', (string) $value) === 1 ? null : '只能填 A、D 或 M（次數由系統計算）';
        }
        if ($value === null) {
            return null;
        }
        if (isset(self::DECIMALS[$field])) {
            return preg_match('/^\d+(\.\d{1,2})?$/', $value) === 1 && (float) $value <= self::DECIMALS[$field]
                ? null : '須為 0–'.self::DECIMALS[$field].'，最多兩位小數';
        }
        if (isset(self::INTEGERS[$field])) {
            return preg_match('/^\d+$/', $value) === 1 && (int) $value <= self::INTEGERS[$field] ? null : '須為 0–'.self::INTEGERS[$field].' 的整數';
        }

        return match ($field) {
            'stem_form' => in_array($value, RecordIssueDetector::STEM_FORMS, true) ? null : '只能填 '.implode('、', RecordIssueDetector::STEM_FORMS),
            'climber_type' => preg_match(RecordIssueDetector::CLIMBER_PATTERN, $value) === 1 && strlen($value) <= 10 ? null : '只能填 N，或 L、V、S 及以 / 分隔的組合',
            'note' => mb_strlen($value) <= 2000 ? null : '不可超過 2000 字',
            default => null,
        };
    }

    /**
     * 有分枝為 A 或主幹備註有 A<1 時整株為 A；沒有分枝存活時整株可能為 A、D 或 M，不自動判定，維持原值由使用者填寫。
     * D／M 次數依連續年度重算。
     *
     * @return array{0: list<array>, 1: list<array>}
     */
    private function calculateStatuses(array $original, array $rows): array
    {
        $errors = [];
        $years = [];
        foreach ($rows as $i => $row) {
            $years[$row['survey_year']][] = $i;
        }

        $letter = fn (?string $status): string => in_array($status[0] ?? '', ['A', 'D', 'M'], true) ? $status[0] : '';
        foreach ($years as $year => $indexes) {
            $branches = array_map(fn (int $i): string => $letter($rows[$i]['branch_status']), $indexes);
            $marked = RecordIssueDetector::hasLivingMark(RecordIssueDetector::mainRow(array_map(fn (int $i): array => $rows[$i], $indexes))['note']);
            $edited = array_values(array_filter($indexes, fn (int $i): bool => $letter($rows[$i]['whole_status']) !== $letter($original[$i]['whole_status'])));
            $wanted = array_values(array_unique(array_map(fn (int $i): string => $letter($rows[$i]['whole_status']), $edited)));

            $target = null;
            $message = null;
            if (in_array('A', $branches, true) || $marked) {
                $target = 'A';
                if ($wanted !== [] && $wanted !== ['A']) {
                    $message = $marked && ! in_array('A', $branches, true) ? '主幹備註有「A<1」，整株須為 A' : '仍有分枝為 A，整株須為 A';
                }
            } elseif (count($wanted) > 1) {
                $message = '同一年度的整株存活狀態須相同';
            } elseif ($wanted !== []) {
                $target = $wanted[0];
            }

            if ($message !== null) {
                foreach ($edited as $i) {
                    $errors[] = ['row' => $i, 'field' => 'whole_status', 'message' => "{$year} 年{$message}"];
                }

                continue;
            }
            if ($target !== null) {
                foreach ($indexes as $i) {
                    if ($letter($rows[$i]['whole_status']) !== $target) {
                        $rows[$i]['whole_status'] = $target;
                    }
                }
            }
        }

        foreach (self::STATUSES as $field) {
            $counts = [];
            foreach ($rows as $i => $row) { // 已依分枝、年度排列
                if (preg_match('/^([DM])(\d*)$/', (string) $row[$field], $match) !== 1) {
                    $counts[$row['stem_id']] = 0;

                    continue;
                }
                $previous = $counts[$row['stem_id']] ?? 0;
                $count = $previous > 0 ? $previous + 1
                    : ($row['survey_year'] === min(HistoricalImportService::YEARS) && $match[2] !== '' ? max(1, (int) $match[2]) : 1);
                $counts[$row['stem_id']] = $count;
                $rows[$i][$field] = $match[1].$count;
            }
        }

        return [$rows, $errors];
    }

    /** 修改後新出現的問題加入清單；原已完成而再次出現者改回未完成。 */
    private function refreshIssues(array $before, array $after): void
    {
        $table = DB::connection(HistoricalImportService::CONNECTION)->table('review_items');
        $key = fn (array $issue): string => $issue['record_id'].'|'.$issue['issue'];
        $known = array_flip(array_map($key, $this->detector->detect($before)));
        foreach ($this->detector->detect($after) as $issue) {
            $where = ['stem_record_id' => $issue['record_id'], 'issue' => $issue['issue']];
            if (! (clone $table)->where($where)->exists()) {
                (clone $table)->insert(ReviewListService::itemValues($issue));
            } elseif (! isset($known[$key($issue)])) {
                (clone $table)->where($where)->update(['fields' => implode(',', $issue['fields']), 'completed_at' => null, 'completed_by' => null, 'updated_at' => now()]);
            }
        }
    }

    private static function text(mixed $value, bool $trimDecimals): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = (string) $value;

        return $trimDecimals && preg_match('/^-?\d+\.\d+$/', $value) === 1 ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
