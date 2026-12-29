<?php

namespace App\Services\NjsMortality;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** 前期資料（2022–2026）待處理問題清單。 */
class ReviewListService
{
    public function __construct(private RecordIssueDetector $detector) {}

    private function db(): Connection
    {
        return DB::connection(HistoricalImportService::CONNECTION);
    }

    /** 清單尚未建立而已有正式資料時建立；重新上傳會連同年度記錄清除清單，下次進入時重建。 */
    public function ensureBuilt(): void
    {
        $db = $this->db();
        if ($db->table('review_items')->exists() || ! $db->table('stem_records')->exists()) {
            return;
        }

        $db->transaction(function () use ($db): void {
            $items = [];
            $ids = [];
            foreach (self::recordQuery($db)->orderBy('t.id')->get()->groupBy('tree_id') as $rows) {
                $rows = $rows->map(fn (object $r): array => (array) $r)->all();
                foreach ($rows as $row) {
                    $ids["{$row['plot_code']}|{$row['survey_year']}|{$row['tag']}|{$row['branch_no']}"] = $row['id'];
                }
                foreach ($this->detector->detect($rows) as $issue) {
                    $items[] = self::itemValues($issue);
                }
            }
            foreach ($this->invalidValues($db) as $key => $values) {
                if (isset($ids[$key])) {
                    $items[] = self::itemValues([
                        'record_id' => $ids[$key], 'issue' => RecordIssueDetector::INVALID_VALUE, 'fields' => array_keys($values),
                    ], implode('；', $values));
                }
            }
            foreach ($this->filledRows($db) as $key => [$fields, $detail]) {
                if (isset($ids[$key])) {
                    $items[] = self::itemValues(['record_id' => $ids[$key], 'issue' => RecordIssueDetector::FILLED, 'fields' => $fields], $detail);
                }
            }
            foreach (array_chunk($items, 500) as $chunk) {
                $db->table('review_items')->insert($chunk);
            }
        });
    }

    /** 正式年度記錄，附樣區、TAG 與分枝。 */
    public static function recordQuery(Connection $db): Builder
    {
        return $db->table('stem_records as r')
            ->join('stems as s', 's.id', '=', 'r.stem_id')
            ->join('trees as t', 't.id', '=', 's.tree_id')
            ->join('plots as p', 'p.id', '=', 't.plot_id')
            ->select('r.*', 's.branch_no', 's.dbh', 't.id as tree_id', 't.tag', 'p.code as plot_code');
    }

    public static function itemValues(array $issue, ?string $detail = null): array
    {
        $now = now();

        return [
            'stem_record_id' => $issue['record_id'], 'issue' => $issue['issue'], 'fields' => implode(',', $issue['fields']),
            'detail' => $detail, 'created_at' => $now, 'updated_at' => $now,
        ];
    }

    /**
     * 符合條件的 TAG，依樣區、編號排序；只看 S 斷點記 0 時，其他年度記過 B 者排在前面。
     *
     * @return list<array{id: int, label: string, pending: bool}>
     */
    public function tags(string $plot = '', string $year = '', string $issue = ''): array
    {
        $rows = $this->itemQuery()
            ->when($plot !== '', fn (Builder $q) => $q->where('p.code', $plot))
            ->when($year !== '', fn (Builder $q) => $q->where('r.survey_year', (int) $year))
            ->when($issue !== '', fn (Builder $q) => $q->where('i.issue', $issue))
            ->groupBy('t.id', 't.tag', 'p.code', 'p.sort_order')
            ->selectRaw('t.id, t.tag, p.code, p.sort_order, SUM(CASE WHEN i.completed_at IS NULL THEN 1 ELSE 0 END) AS pending')
            ->get()->all();

        $broken = $issue === RecordIssueDetector::S_BREAK_ZERO
            ? $this->db()->table('review_items as i')
                ->join('stem_records as r', 'r.id', '=', 'i.stem_record_id')
                ->join('stem_records as o', 'o.stem_id', '=', 'r.stem_id')
                ->join('stems as s', 's.id', '=', 'r.stem_id')
                ->where('i.issue', $issue)->where('o.stem_form', 'like', '%B%')->where('o.branch_status', 'A')
                ->distinct()->pluck('s.tree_id')->flip()->all()
            : [];

        usort($rows, fn (object $a, object $b): int => [isset($broken[$a->id]) ? 0 : 1, $a->sort_order] <=> [isset($broken[$b->id]) ? 0 : 1, $b->sort_order]
            ?: strnatcmp($a->tag, $b->tag));

        return array_map(fn (object $r): array => [
            'id' => (int) $r->id, 'label' => "{$r->code} {$r->tag}", 'pending' => (int) $r->pending > 0,
        ], $rows);
    }

    /** @return array<int, array{items: int, pending: int, tags: int}> 年度 → 問題數、未完成數、未完成 TAG 數 */
    public function progress(): array
    {
        $progress = [];
        foreach ($this->itemQuery()->groupBy('r.survey_year')->orderBy('r.survey_year')
            ->selectRaw('r.survey_year, COUNT(*) AS items, SUM(CASE WHEN i.completed_at IS NULL THEN 1 ELSE 0 END) AS pending, COUNT(DISTINCT CASE WHEN i.completed_at IS NULL THEN t.id END) AS tags')
            ->get() as $row) {
            $progress[(int) $row->survey_year] = ['items' => (int) $row->items, 'pending' => (int) $row->pending, 'tags' => (int) $row->tags];
        }

        return $progress;
    }

    /** 一個 TAG 的全部問題，依年度、分枝及問題順序排列。 */
    public function itemsOfTree(int $treeId): array
    {
        $order = array_flip(array_keys(RecordIssueDetector::ISSUES));
        $items = $this->itemQuery()->where('t.id', $treeId)
            ->get(['i.id', 'i.stem_record_id', 'i.issue', 'i.fields', 'i.detail', 'i.completed_at', 'r.survey_year', 's.branch_no'])
            ->map(fn (object $i): array => (array) $i)->all();
        usort($items, fn (array $a, array $b): int => [$a['survey_year'], $a['branch_no'], $order[$a['issue']] ?? 99]
            <=> [$b['survey_year'], $b['branch_no'], $order[$b['issue']] ?? 99]);

        return $items;
    }

    public function setCompleted(int $treeId, int $itemId, bool $completed, ?int $userId): void
    {
        abort_unless($this->itemQuery()->where('t.id', $treeId)->where('i.id', $itemId)->exists(), 404);
        $this->db()->table('review_items')->where('id', $itemId)->update([
            'completed_at' => $completed ? now() : null, 'completed_by' => $completed ? $userId : null, 'updated_at' => now(),
        ]);
    }

    private function itemQuery(): Builder
    {
        return $this->db()->table('review_items as i')
            ->join('stem_records as r', 'r.id', '=', 'i.stem_record_id')
            ->join('stems as s', 's.id', '=', 'r.stem_id')
            ->join('trees as t', 't.id', '=', 's.tree_id')
            ->join('plots as p', 'p.id', '=', 't.plot_id');
    }

    /**
     * 以其他年度資料補值的年度記錄：復活補值、補建列，以及備註註明補值者（Lan 7513-0、NanI 102-0256-1）。
     *
     * @return array<string, array{0: list<string>, 1: string}> 樣區|年度|TAG|分枝 → [補值欄位, 說明]
     */
    private function filledRows(Connection $db): array
    {
        $key = fn (object $r): string => "{$r->plot_code}|{$r->survey_year}|{$r->tag}|{$r->branch_no}";
        $rows = [];
        $changes = $db->table('cleaning_changes')->orderBy('id')
            ->whereIn('code', ['revival', 'revival_fill'])->where('field', '!=', 'note')
            ->get();
        foreach ($changes as $change) {
            if ($change->survey_year == 2022 && $change->field === 'crown_vine_cover') {
                continue; // 2022 年無此欄，補值後已清空
            }
            $rows[$key($change)][0][] = $change->field;
            if ($change->field === 'branch_status') {
                $year = preg_replace('/\D+/', '', (string) $change->reason);
                $rows[$key($change)][1] = "原分枝存活狀態記 {$change->old_value}，以 {$year} 年資料補";
            }
        }
        $rows = array_filter($rows, fn (array $row): bool => isset($row[1])); // 只改整株狀態者沒有補值

        $columns = array_keys(array_diff_key(RecordEditService::FIELDS, ['note' => true]));
        $inserted = $db->table('cleaning_changes')->where('code', 'xlsx_insert')->get()->keyBy($key);
        foreach ($db->table('cleaned_rows')->where('note', 'like', '%資料補%')->get()->keyBy($key)->union($inserted) as $k => $row) {
            $rows[$k] ??= [$columns, $inserted->has($k) ? '原始檔沒有這一列，參考前後年度補上' : '備註註明以其他年度資料補'];
        }

        return $rows;
    }

    /** @return array<string, array<string, string>> 樣區|年度|TAG|分枝 → [欄位 → 原記值說明] */
    private function invalidValues(Connection $db): array
    {
        $values = [];
        foreach ($db->table('cleaning_changes')->where('code', 'invalid_to_note')->where('field', '!=', 'note')->orderBy('id')->get() as $change) {
            $label = RecordEditService::FIELDS[$change->field] ?? $change->field;
            $values["{$change->plot_code}|{$change->survey_year}|{$change->tag}|{$change->branch_no}"][$change->field]
                = "{$label}原記 {$change->old_value}";
        }

        return $values;
    }
}
