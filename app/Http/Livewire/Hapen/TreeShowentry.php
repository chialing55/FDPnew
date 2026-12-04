<?php

namespace App\Http\Livewire\Hapen;

use App\Services\Hapen\TreeEntryPreparationService;
use App\Services\Hapen\TreeEntryService;
use App\Services\Hapen\TreeRecruitService;
use App\Support\ResolvesActorAccount;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TreeShowentry extends Component
{
    use ResolvesActorAccount;

    #[Locked]
    public string $entry = '1';

    #[Locked]
    public ?int $qx = null;

    #[Locked]
    public ?int $qy = null;

    #[Locked]
    public int $sqx = 1;

    #[Locked]
    public int $sqy = 1;

    public array $qxOptions = [];

    public array $qyOptions = [];

    public array $records = [];

    public bool $ready = false;

    public bool $tablesExist = false;

    public bool $recruitReady = false;

    public bool $selected = false;

    public ?array $previousUnit = null;

    public ?array $nextUnit = null;

    public ?array $previousQuadrat = null;

    public ?array $nextQuadrat = null;

    public ?array $suggestedStartingPoint = null;

    public string $message = '';

    public string $messageStatus = 'info';

    public function mount(string $entry = '1'): void
    {
        $this->authorizeEntry();
        abort_unless(in_array($entry, ['1', '2'], true), 404);
        $this->entry = $entry;
        $this->refreshReady();
    }

    public function prepare(): void
    {
        $this->authorizeEntry();
        abort_unless($this->entry === '1' && (bool) auth()->user()?->is_admin, 403);
        try {
            $count = app(TreeEntryPreparationService::class)->prepare($this->actorAccount());
            $this->message = "已建立兩份輸入名單，各 {$count} 筆。";
            $this->messageStatus = 'success';
            $this->refreshReady();
        } catch (ValidationException $exception) {
            $this->message = collect($exception->errors())->flatten()->first();
            $this->messageStatus = 'error';
        } catch (\Throwable $exception) {
            report($exception);
            $this->message = '建立失敗，請由管理員檢查；既有輸入資料不會覆寫。';
            $this->messageStatus = 'error';
        }
    }

    public function selectWorkUnit(array $target): void
    {
        $this->authorizeEntry();
        $this->refreshReady();
        if (! $this->ready) {
            return;
        }
        $qx = filter_var($target['qx'] ?? null, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
        $qy = isset($target['qy']) ? filter_var($target['qy'], FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) : null;
        abort_unless($qx !== null && in_array($qx, $this->qxOptions, true), 422);
        $service = app(TreeEntryService::class);
        $units = $service->units($this->entry);
        $this->qyOptions = collect($units)->where('qx', $qx)->pluck('qy')->unique()->sort()->values()->all();
        if ($qy === null) {
            $this->qx = $qx;
            $this->qy = null;
            $this->selected = false;
            $this->records = [];
            $this->previousQuadrat = null;
            $this->nextQuadrat = null;

            return;
        }
        $sqx = filter_var($target['sqx'] ?? 1, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
        $sqy = filter_var($target['sqy'] ?? 1, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
        abort_unless(in_array($qy, $this->qyOptions, true) && in_array($sqx, [1, 2], true) && in_array($sqy, [1, 2], true), 422);
        $this->qx = $qx;
        $this->qy = $qy;
        $this->sqx = $sqx;
        $this->sqy = $sqy;
        $this->selected = true;
        $unit = $this->unit();
        $this->records = $service->rows($this->entry, $unit);
        $this->recruitReady = app(TreeRecruitService::class)->schemaReady($this->entry);
        $subquadrats = array_map(fn (array $coordinates) => ['qx' => $qx, 'qy' => $qy, 'sqx' => $coordinates[0], 'sqy' => $coordinates[1]], [[1, 1], [1, 2], [2, 2], [2, 1]]);
        $index = array_search($unit, $subquadrats, true);
        $this->previousUnit = $index > 0 ? $subquadrats[$index - 1] : null;
        $this->nextUnit = $index < count($subquadrats) - 1 ? $subquadrats[$index + 1] : null;
        $quadrats = collect($units)->map(fn (array $item) => ['qx' => $item['qx'], 'qy' => $item['qy'], 'sqx' => 1, 'sqy' => 1])->unique()->values()->all();
        $quadratIndex = array_search(['qx' => $qx, 'qy' => $qy, 'sqx' => 1, 'sqy' => 1], $quadrats, true);
        $this->previousQuadrat = $quadratIndex !== false && $quadratIndex > 0 ? $quadrats[$quadratIndex - 1] : null;
        $this->nextQuadrat = $quadratIndex !== false && $quadratIndex < count($quadrats) - 1 ? $quadrats[$quadratIndex + 1] : null;
        $this->dispatchMainGrid(true);
    }

    private function dispatchMainGrid(bool $resetPage = false): void
    {
        $this->dispatch('data-entry-grid-data', containerId: $this->gridId(), records: $this->records,
            columns: config('tree-entry.surveys.hapen_tree.columns'), behavior: 'tree-entry',
            pagination: config('tree-entry.surveys.hapen_tree.pagination') + ['resetPage' => $resetPage],
            newRecordStatus: '-9',
            mainStemStatusOnly: (bool) config('tree-entry.surveys.hapen_tree.mainStemStatusOnly', false));
    }

    public function openRecruit(): void
    {
        $this->authorizeEntry();
        abort_unless($this->selected && $this->qx !== null && $this->qy !== null, 422);
        $service = app(TreeRecruitService::class);
        abort_unless($service->schemaReady($this->entry), 422, '請先執行新增植株 migration。');
        $columns = config('tree-entry.surveys.hapen_tree.recruit.columns');
        foreach ($columns as &$column) {
            if ($column['data'] === 'csp') {
                $column['source'] = $service->speciesOptions($this->entry);
            }
        }
        unset($column);
        $this->dispatch('tree-entry-recruit-data', containerId: $this->recruitGridId(), mainGridId: $this->gridId(),
            records: $service->blankRows($this->unit()), columns: $columns,
            saveMethod: 'saveRecruitRows', saveGuardGridIds: [$this->gridId()]);
    }

    public function saveRecruitRows(array $rows): void
    {
        $this->authorizeEntry();
        abort_unless($this->selected && $this->qx !== null && $this->qy !== null, 422);
        try {
            $result = app(TreeRecruitService::class)->save($this->entry, $this->unit(), $rows, $this->actorAccount());
        } catch (\Throwable $exception) {
            report($exception);
            $result = ['ok' => false, 'status' => 'error', 'message' => '新增儲存失敗，輸入內容仍保留，請核對牌號或稍後重試。', 'errors' => []];
        }
        $this->dispatch('data-entry-save-result', ...(['containerId' => $this->recruitGridId()] + $result));
        if ($result['ok']) {
            $this->records = app(TreeEntryService::class)->rows($this->entry, $this->unit());
            $this->dispatchMainGrid();
        }
    }

    public function deleteRecruit(string $stemid, int $version): void
    {
        $this->authorizeEntry();
        abort_unless($this->selected && $this->qx !== null && $this->qy !== null, 422);
        try {
            $result = app(TreeRecruitService::class)->delete($this->entry, $this->unit(), $stemid, $version);
        } catch (\Throwable $exception) {
            report($exception);
            $result = ['ok' => false, 'status' => 'error', 'message' => '刪除失敗，請稍後重試。', 'errors' => []];
        }
        $this->message = $result['message'];
        $this->messageStatus = $result['status'];
        if ($result['ok']) {
            $this->records = app(TreeEntryService::class)->rows($this->entry, $this->unit());
            $this->dispatchMainGrid();
        }
    }

    public function saveRows(array $rows): array
    {
        $this->authorizeEntry();
        if (! $this->selected || $this->qx === null || $this->qy === null) {
            abort(422, '請先選擇小區。');
        }
        try {
            $result = app(TreeEntryService::class)->save($this->entry, $this->unit(), $rows, $this->actorAccount());
        } catch (\Throwable $exception) {
            report($exception);
            $result = ['ok' => false, 'status' => 'error', 'message' => '儲存失敗，輸入內容仍保留在畫面上，請稍後再試。', 'errors' => []];
        }
        $this->dispatch('data-entry-save-result', ...(['containerId' => $this->gridId()] + $result));

        return $result;
    }

    public function saveBeforeSpecialModification(array $rows, string $stemid): void
    {
        $this->authorizeEntry();
        abort_unless($this->selected && $this->qx !== null && $this->qy !== null, 422);
        $target = collect(app(TreeEntryService::class)->rows($this->entry, $this->unit()))->firstWhere('stemid', $stemid);
        abort_unless($target !== null && (string) $target['status'] !== '-9', 422);
        $result = $this->saveRows($rows);
        if (! $result['ok']) {
            return;
        }
        $record = collect($result['rows'])->firstWhere('stemid', $stemid);
        abort_unless($record !== null, 422);
        $this->dispatch('tree-entry-special-open', containerId: $this->gridId(), record: $record,
            specialModification: config('tree-entry.surveys.hapen_tree.specialModification'),
            options: ['species' => app(TreeEntryService::class)->speciesOptions()]);
    }

    public function saveSpecialModification(array $data): void
    {
        $this->authorizeEntry();
        abort_unless($this->selected && $this->qx !== null && $this->qy !== null, 422);
        try {
            $result = app(TreeEntryService::class)->saveSpecialModification($this->entry, $this->unit(), $data, $this->actorAccount());
        } catch (\Throwable $exception) {
            report($exception);
            $result = ['ok' => false, 'errors' => [], 'message' => '特殊修改儲存失敗，輸入內容仍保留在畫面上。'];
        }
        if ($result['ok']) {
            $this->records = $result['rows'];
            $this->dispatch('data-entry-save-result', ...(['containerId' => $this->gridId(), 'status' => 'success'] + $result));
        }
        $this->dispatch('tree-entry-special-save-result', dialogId: $this->gridId().'-special',
            ok: $result['ok'], errors: $result['errors'], message: $result['message']);
    }

    public function gridId(): string
    {
        return 'hapen-tree-entry'.$this->entry.'-work-unit-grid';
    }

    public function recruitGridId(): string
    {
        return 'hapen-tree-entry'.$this->entry.'-recruit-work-unit-grid';
    }

    private function refreshReady(): void
    {
        $this->tablesExist = Schema::connection('hapen_tree')->hasTable('record1')
            && Schema::connection('hapen_tree')->hasTable('record2');
        $this->ready = app(TreeEntryPreparationService::class)->ready($this->entry);
        if ($this->ready) {
            $this->qxOptions = collect(app(TreeEntryService::class)->units($this->entry))->pluck('qx')->unique()->sort()->values()->all();
            $this->suggestedStartingPoint = app(TreeEntryService::class)->firstWithoutDate($this->entry);
        }
    }

    private function unit(): array
    {
        return ['qx' => $this->qx, 'qy' => $this->qy, 'sqx' => $this->sqx, 'sqy' => $this->sqy];
    }

    private function authorizeEntry(): void
    {
        abort_unless(auth()->user()?->canScope('hapen', 'tree'), 403);
    }

    public function render()
    {
        return view('livewire.hapen.tree-showentry');
    }
}
