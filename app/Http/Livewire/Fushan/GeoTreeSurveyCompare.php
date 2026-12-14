<?php

namespace App\Http\Livewire\Fushan;

use App\Services\Fushan\GeoTreeComparisonService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use App\Support\DataComparison\DownloadsComparisonExcel;
use Livewire\Attributes\Locked;

class GeoTreeSurveyCompare extends Component
{
    use DownloadsComparisonExcel;

    private const COMPARISON_EXPORT = [
        'filename' => 'geo_trees_compare',
        'columns' => 'data-comparison.tree.displayColumns',
    ];

    #[Locked]
    public string $statusNote = '按「開始比對」後，會一次比對全部可輸入的 GEO-TREES 資料。';
    #[Locked]
    public bool $hasCompared = false;
    #[Locked]
    public string $comparisonError = '';
    #[Locked]
    public int $eligible = 0;
    #[Locked]
    public int $locked = 0;
    #[Locked]
    public int $differenceCount = 0;
    #[Locked]
    public int $page = 1;
    #[Locked]
    public int $perPage = 100;
    #[Locked]
    public array $rows = [];
    #[Locked]
    public string $resultKey = '';

    public function mount(): void
    {
        $this->authorizeComparison();
    }

    public function compare(GeoTreeComparisonService $service): void
    {
        $this->authorizeComparison();
        if ($this->resultKey !== '') session()->forget($this->resultKey);
        $this->hasCompared = false;
        $this->comparisonError = '';
        $this->rows = [];
        $this->eligible = $this->locked = $this->differenceCount = 0;
        $this->page = 1;
        try {
            if (!$this->tablesExist()) {
                $this->statusNote = 'record1 或 record2 尚未建立，請先產生 GEO-TREES 輸入表。';
                return;
            }
            $result = $service->compare();
        } catch (\DomainException $exception) {
            $this->comparisonError = $exception->getMessage();
            $this->statusNote = '尚未進行比對。';
            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->statusNote = '比對失敗，請稍後重試或聯絡管理員；輸入資料未異動。';
            return;
        }
        $this->resultKey = 'geo_tree_compare.' . Str::uuid();
        session()->put($this->resultKey, $result['differences']);
        $this->eligible = $result['eligible'];
        $this->locked = $result['locked'];
        $this->differenceCount = count($result['differences']);
        $this->hasCompared = true;
        $this->statusNote = '已完成本次比對。修正輸入資料後，請重新開始比對更新結果。';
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
        if ($this->resultKey === '' || !session()->has($this->resultKey)) {
            $this->hasCompared = false;
            $this->rows = [];
            $this->statusNote = '比對結果已失效，請重新開始比對。';
            return;
        }
        $all = session()->get($this->resultKey);
        $this->rows = array_slice($all, ($this->page - 1) * $this->perPage, $this->perPage);
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->differenceCount / $this->perPage));
    }

    private function tablesExist(): bool
    {
        return Schema::connection('fs_geo_tree_survey')->hasTable('record1')
            && Schema::connection('fs_geo_tree_survey')->hasTable('record2');
    }

    private function authorizeComparison(): void
    {
        abort_unless(auth()->user()?->canScope('fushan', 'geo-tree-survey'), 403);
    }

    public function render()
    {
        return view('livewire.fushan.geo-tree-survey-compare', ['lastPage' => $this->lastPage()]);
    }
}
