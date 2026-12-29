<?php

namespace App\Http\Livewire\Nanjenshan;

use App\Services\NjsMortality\HistoricalImportService;
use App\Services\NjsMortality\RecordEditService;
use App\Services\NjsMortality\RecordIssueDetector;
use App\Services\NjsMortality\ReviewListService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** 南仁山樹木健康資料修改（限管理員）：前期資料待處理清單與個別編號修改。 */
class MortalityRecordEdit extends Component
{
    public const GRID_ID = 'njs-mortality-edit-grid';

    /** historical：前期資料待處理清單；tag：個別編號；空字串：尚未選擇。 */
    #[Locked]
    public string $mode = '';

    public string $filterPlot = '';

    public string $filterYear = '2026';

    public string $filterIssue = '';

    public string $searchPlot = 'Lan';

    public string $searchTag = '';

    #[Locked]
    public ?int $treeId = null;

    #[Locked]
    public string $version = '';

    public string $message = '';

    public string $messageStatus = 'info';

    public function mount(ReviewListService $reviews): void
    {
        $this->authorizeAdmin();
        $reviews->ensureBuilt();
    }

    /** 進入前期資料修改，或變更清單條件後重新載入。 */
    public function openHistorical(): void
    {
        $this->authorizeAdmin();
        $this->mode = 'historical';
        $this->message = '';
        $tags = $this->tags();
        $first = collect($tags)->firstWhere('pending', true) ?? ($tags[0] ?? null);
        $this->load($first['id'] ?? null);
    }

    public function openTag(): void
    {
        $this->authorizeAdmin();
        $this->mode = 'tag';
        $this->message = '';
        $tag = strtoupper(trim($this->searchTag));
        $id = $tag === '' ? null : $this->db()->table('trees as t')->join('plots as p', 'p.id', '=', 't.plot_id')
            ->where('p.code', $this->searchPlot)->where('t.tag', $tag)->value('t.id');
        $this->load($id === null ? null : (int) $id);
        if ($id === null) {
            $this->notify($tag === '' ? '請輸入編號。' : "{$this->searchPlot} 查無編號 {$tag}。", 'error');
        }
    }

    public function selectTree(int $treeId): void
    {
        $this->authorizeAdmin();
        if ($this->mode === 'historical' && in_array($treeId, array_column($this->tags(), 'id'), true)) {
            $this->message = '';
            $this->load($treeId);
        }
    }

    /** 由目前編號往後找未完成的編號，到末尾後繞回開頭。 */
    public function nextUnfinished(): void
    {
        $this->authorizeAdmin();
        $tags = $this->tags();
        $position = array_search($this->treeId, array_column($tags, 'id'), true);
        $start = $position === false ? 0 : $position + 1;
        foreach ([...array_slice($tags, $start), ...array_slice($tags, 0, $start)] as $tag) {
            if ($tag['pending']) {
                $this->message = '';
                $this->load($tag['id']);

                return;
            }
        }
        $this->notify('目前條件下的項目已全部完成。', 'success');
    }

    public function toggleItem(int $itemId, bool $completed, ReviewListService $reviews): void
    {
        $this->authorizeAdmin();
        abort_if($this->treeId === null, 404);
        $reviews->setCompleted($this->treeId, $itemId, $completed, auth()->id());
        $this->message = '';
        $this->dispatch('njs-mortality-edit-flags', flags: $this->flags());
    }

    public function saveRows(array $rows, bool $confirmed = false): void
    {
        $this->authorizeAdmin();
        abort_if($this->treeId === null, 404);
        $service = app(RecordEditService::class);
        $result = $service->save($this->treeId, $rows, $this->version, $this->mode, $confirmed, auth()->id());

        $payload = ['containerId' => self::GRID_ID, 'ok' => $result['ok'], 'message' => $result['message'], 'errors' => $result['errors'] ?? [],
            'awaitingConfirm' => isset($result['cascades']),
            'status' => isset($result['cascades']) ? 'warning' : ($result['ok'] ? 'success' : 'error')];
        if ($result['ok']) {
            $fresh = $service->rows($this->treeId);
            $this->version = RecordEditService::version($fresh);
            $payload['rows'] = $fresh;
            if ($result['changed'] === 0) {
                $payload['status'] = 'info';
            } else {
                $payload['message'] = "已儲存 {$result['changed']} 格修改".($result['auto'] > 0 ? "（含自動計算 {$result['auto']} 格）" : '').'。處理完成的問題請勾選「完成」。';
            }
            $this->dispatch('njs-mortality-edit-flags', flags: $this->flags());
        }
        $this->dispatch('data-entry-save-result', ...$payload);
        if (isset($result['cascades'])) {
            $this->dispatch('njs-mortality-edit-confirm', cascades: $result['cascades']);
        }
    }

    public function render(ReviewListService $reviews)
    {
        $tags = $this->mode === 'historical' ? $this->tags() : [];
        $rows = $this->treeId === null ? [] : app(RecordEditService::class)->rows($this->treeId);

        return view('livewire.nanjenshan.mortality-record-edit', [
            'plots' => $this->db()->table('plots')->orderBy('sort_order')->pluck('name', 'code')->all(),
            'years' => HistoricalImportService::YEARS,
            'issues' => RecordIssueDetector::ISSUES,
            'progress' => $reviews->progress(),
            'tags' => $tags,
            'position' => array_search($this->treeId, array_column($tags, 'id'), true),
            'tree' => $this->treeId === null ? null : $this->db()->table('trees as t')->join('plots as p', 'p.id', '=', 't.plot_id')
                ->where('t.id', $this->treeId)->first(['t.*', 'p.code as plot_code']),
            'items' => $this->treeId === null ? [] : $this->describeItems($rows),
        ]);
    }

    private function load(?int $treeId): void
    {
        $this->treeId = $treeId;
        if ($treeId === null) {
            return;
        }
        $rows = app(RecordEditService::class)->rows($treeId);
        $this->version = RecordEditService::version($rows);
        $this->dispatch('njs-mortality-edit-flags', flags: $this->flags());
        $this->dispatch('data-entry-grid-data',
            containerId: self::GRID_ID, columns: $this->columns(), records: $rows, behavior: 'njs-mortality-edit', saveMethod: 'saveRows');
    }

    /** 清單每項附目前值；原問題已不存在者註明，仍由使用者勾選完成。 */
    private function describeItems(array $rows): array
    {
        $byId = array_column($rows, null, 'id');
        $current = [];
        foreach (app(RecordIssueDetector::class)->detect($rows) as $issue) {
            $current[$issue['record_id'].'|'.$issue['issue']] = true;
        }

        return array_map(function (array $item) use ($rows, $byId, $current): array {
            $row = $byId[$item['stem_record_id']];
            $values = array_map(fn (string $field): string => RecordEditService::FIELDS[$field].'：'.($row[$field] ?? '空白'), $item['issue'] === RecordIssueDetector::FILLED ? ['branch_status'] : explode(',', $item['fields']));
            $conflicts = $this->conflicts($item, $rows);

            return $item + [
                'values' => $conflicts === [] ? implode('，', $values) : $this->describeConflicts($row['whole_status'], $conflicts),
                'resolved' => ! in_array($item['issue'], RecordIssueDetector::FROM_CLEANING, true) && ! isset($current[$item['stem_record_id'].'|'.$item['issue']]),
            ];
        }, app(ReviewListService::class)->itemsOfTree($this->treeId));
    }

    /** 整株狀態與分枝不符的項目中，造成衝突的分枝列；其他問題或已排除者為空。 */
    private function conflicts(array $item, array $rows): array
    {
        return $item['issue'] !== RecordIssueDetector::WHOLE_MISMATCH ? [] : app(RecordIssueDetector::class)->conflictingBranches(
            array_values(array_filter($rows, fn (array $row): bool => (int) $row['survey_year'] === (int) $item['survey_year'])));
    }

    /** 例：整株 D1；分枝 1 為 A。 */
    private function describeConflicts(?string $whole, array $conflicts): string
    {
        $branches = [];
        foreach ($conflicts as $row) {
            $branches[$row['branch_status']][] = $row['branch_no'];
        }

        return "整株 {$whole}；".implode('，', array_map(
            fn (string $status, array $numbers): string => '分枝 '.implode('、', $numbers)." 為 {$status}", array_keys($branches), $branches));
    }

    /** 未完成問題的格子：年度記錄 id → 欄位，供表格標示。整株與分枝不符者，標示整株狀態及造成衝突的分枝。 */
    private function flags(): array
    {
        if ($this->treeId === null) {
            return [];
        }
        $flags = [];
        $rows = app(RecordEditService::class)->rows($this->treeId);
        foreach (app(ReviewListService::class)->itemsOfTree($this->treeId) as $item) {
            if ($item['completed_at'] !== null) {
                continue;
            }
            $conflicts = $this->conflicts($item, $rows);
            $cells = [[$item['stem_record_id'], $conflicts === [] ? explode(',', $item['fields']) : ['whole_status']]];
            foreach ($conflicts as $row) {
                $cells[] = [$row['id'], ['branch_status']];
            }
            foreach ($cells as [$id, $fields]) {
                $flags[$id] = array_values(array_unique([...($flags[$id] ?? []), ...$fields]));
            }
        }

        return $flags;
    }

    private function tags(): array
    {
        return app(ReviewListService::class)->tags($this->filterPlot, $this->filterYear, $this->filterIssue);
    }

    private function columns(): array
    {
        $headers = [
            'whole_status' => ['整株<br>狀態', 54], 'branch_status' => ['分枝<br>狀態', 54], 'living_length' => ['存活<br>長度', 54],
            'stem_form' => ['主軸<br>形態', 70], 'break_height' => ['斷點<br>距離', 54], 'leaning' => ['主軸<br>偏斜', 54],
            'abnormal_growth' => ['異常<br>增生', 54], 'branch_crown' => ['枝冠<br>完整', 54], 'leaf_crown' => ['葉冠<br>完整', 54],
            'direct_light' => ['直射<br>光照', 54], 'climber_type' => ['纏繞<br>類別', 78], 'climber_cover' => ['纏繞<br>覆蓋', 54],
            'crown_vine_cover' => ['樹冠<br>被藤', 54], 'fungi' => ['真菌', 46], 'insect' => ['昆蟲', 46], 'note' => ['備註', 330],
        ];
        $options = ['stem_form' => RecordIssueDetector::STEM_FORMS, 'climber_type' => RecordIssueDetector::CLIMBER_TYPES];
        $columns = [
            ['data' => 'branch_no', 'header' => 'b', 'width' => 40, 'readOnly' => true],
            ['data' => 'survey_year', 'header' => '年度', 'width' => 52, 'readOnly' => true],
            ['data' => 'dbh', 'header' => 'DBH', 'width' => 52, 'readOnly' => true],
        ];
        foreach ($headers as $field => [$header, $width]) {
            $columns[] = ['data' => $field, 'header' => $header, 'width' => $width]
                + (isset($options[$field]) ? ['type' => 'autocomplete', 'source' => $options[$field], 'strict' => false, 'filter' => false, 'visibleRows' => 16] : []);
        }

        return $columns;
    }

    private function notify(string $message, string $status): void
    {
        $this->message = $message;
        $this->messageStatus = $status;
    }

    private function db()
    {
        return DB::connection(HistoricalImportService::CONNECTION);
    }

    private function authorizeAdmin(): void
    {
        abort_unless((int) (auth()->user()?->is_admin ?? 0) === 1, 403);
    }
}
