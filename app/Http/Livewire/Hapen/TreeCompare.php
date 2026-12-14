<?php

namespace App\Http\Livewire\Hapen;

use App\Services\Hapen\TreeEntryPreparationService;
use App\Services\Hapen\TreeEntryService;
use App\Support\TreeEntry\TreeEntryComparator;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use App\Support\DataComparison\DownloadsComparisonExcel;

class TreeCompare extends Component
{
    use DownloadsComparisonExcel;

    private const COMPARISON_EXPORT = [
        'filename' => 'hapen_tree_compare',
        'columns' => 'data-comparison.tree.displayColumns',
    ];

    #[Locked]
    public string $statusNote = '按「開始比對」後，會比對兩次輸入的全部可輸入資料，日期完整後才進行比對。';

    #[Locked]
    public bool $hasCompared = false;
    #[Locked]
    public string $comparisonError = '';

    #[Locked]
    public int $eligible = 0;

    #[Locked]
    public int $differenceCount = 0;

    #[Locked]
    public int $page = 1;

    #[Locked]
    public array $rows = [];

    #[Locked]
    public string $resultKey = '';

    private const PER_PAGE = 100;

    public function mount(): void
    {
        $this->authorizeComparison();
    }

    public function compare(): void
    {
        $this->authorizeComparison();
        if ($this->resultKey !== '') {
            session()->forget($this->resultKey);
        }
        $this->hasCompared = false;
        $this->comparisonError = '';
        $this->rows = [];
        try {
            $preparation = app(TreeEntryPreparationService::class);
            if (! $preparation->ready('1') || ! $preparation->ready('2')) {
                $this->statusNote = '尚未備妥兩份輸入名單，請先完成 migration，並至第一次輸入建立輸入名單。';

                return;
            }
            $service = app(TreeEntryService::class);
            app(\App\Support\DataComparison\EntryComparator::class)->assertQueryDatesComplete([[
                $service->query('1')->where('show', 1), $service->query('2')->where('show', 1),
            ]]);
            $columns = config('tree-entry.surveys.hapen_tree.compareColumns');
            $newColumns = config('tree-entry.surveys.hapen_tree.newCompareColumns');
            $fields = array_values(array_unique(array_merge(['stemid', 'qx', 'qy', 'sqx', 'sqy', 'show'], array_keys($columns), array_keys($newColumns))));
            $first = $service->query('1')->get($fields)->map(fn ($row) => (array) $row)->all();
            $second = $service->query('2')->get($fields)->map(fn ($row) => (array) $row)->all();
            $additional = collect(array_merge($first, $second))->where('status', '-9')->pluck('stemid')
                ->mapWithKeys(fn ($stemid) => [$stemid => $newColumns])->all();
            $result = app(TreeEntryComparator::class)->compare($first, $second, $columns, [], $additional);
        } catch (\DomainException $exception) {
            $this->comparisonError = $exception->getMessage();
            $this->statusNote = '尚未進行比對。';
            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->statusNote = '比對失敗，請稍後重試或聯絡管理員；輸入資料未異動。';

            return;
        }
        $this->resultKey = 'hapen_tree_compare.'.Str::uuid();
        session()->put($this->resultKey, $result['differences']);
        $this->eligible = $result['eligible'];
        $this->differenceCount = count($result['differences']);
        $this->hasCompared = true;
        $this->statusNote = '已完成本次比對。修正輸入資料後，請重新按「開始比對」更新結果。';
        $this->page = 1;
        $this->loadPage();
    }

    public function previousPage(): void
    {
        $this->authorizeComparison();
        $this->page = max(1, $this->page - 1);
        $this->loadPage();
    }

    public function nextPage(): void
    {
        $this->authorizeComparison();
        $this->page = min($this->lastPage(), $this->page + 1);
        $this->loadPage();
    }

    private function loadPage(): void
    {
        if (! session()->has($this->resultKey)) {
            $this->hasCompared = false;
            $this->rows = [];
            $this->statusNote = '比對結果已失效，請重新開始比對。';

            return;
        }
        $this->rows = array_slice(session()->get($this->resultKey), ($this->page - 1) * self::PER_PAGE, self::PER_PAGE);
    }

    private function lastPage(): int
    {
        return max(1, (int) ceil($this->differenceCount / self::PER_PAGE));
    }

    private function authorizeComparison(): void
    {
        abort_unless(auth()->user()?->canScope('hapen', 'tree'), 403);
    }

    public function render()
    {
        return view('livewire.hapen.tree-compare', ['lastPage' => $this->lastPage()]);
    }
}
