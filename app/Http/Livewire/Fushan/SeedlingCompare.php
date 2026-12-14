<?php

namespace App\Http\Livewire\Fushan;

use App\Services\Fushan\SeedlingComparisonService;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use App\Support\DataComparison\DownloadsComparisonExcel;

class SeedlingCompare extends Component
{
    use DownloadsComparisonExcel;

    private const COMPARISON_EXPORT = [
        'filename' => 'fushan_seedling_compare',
        'columns' => 'data-comparison.seedlingDisplayColumns',
    ];

    #[Locked]
    public string $statusNote = '按「開始比對」後，會比對全部樣站的兩次輸入資料，先確認兩次輸入皆無缺漏日期，再列出缺資料及欄位差異。';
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
    public array $counts = [];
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
        if ($this->resultKey !== '') session()->forget($this->resultKey);
        $this->hasCompared = false;
        $this->comparisonError = '';
        $this->rows = [];
        $this->eligible = $this->differenceCount = 0;
        $this->counts = [];
        $this->page = 1;
        try {
            $result = app(SeedlingComparisonService::class)->compare();
        } catch (\DomainException $exception) {
            $this->comparisonError = $exception->getMessage();
            $this->statusNote = '尚未進行比對。';
            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->statusNote = '比對失敗，請稍後重試或聯絡管理員；輸入資料未異動。';
            return;
        }
        $this->resultKey = 'seedling_compare.'.Str::uuid();
        session()->put($this->resultKey, $result['differences']);
        $this->eligible = $result['eligible'];
        $this->counts = $result['counts'];
        $this->differenceCount = count($result['differences']);
        $this->hasCompared = true;
        $this->statusNote = '已完成本次比對。修正並儲存輸入資料後，請重新開始比對更新結果。';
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
        $this->rows = array_slice(session()->get($this->resultKey), ($this->page - 1) * self::PER_PAGE, self::PER_PAGE);
    }

    private function lastPage(): int
    {
        return max(1, (int) ceil($this->differenceCount / self::PER_PAGE));
    }

    private function authorizeComparison(): void
    {
        abort_unless(auth()->user()?->canScope('fushan', 'seedling'), 403);
    }

    public function render()
    {
        return view('livewire.fushan.seedling-compare', ['lastPage' => $this->lastPage()]);
    }
}
