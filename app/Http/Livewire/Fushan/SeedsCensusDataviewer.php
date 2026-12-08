<?php

namespace App\Http\Livewire\Fushan;

use App\Models\FsSeedsDateinfo;
use App\Models\FsSeedsFulldata;
use App\Support\Fushan\SeedTrap;
use Livewire\Component;

class SeedsCensusDataviewer extends Component
{
    private const COLUMNS = ['census', 'trap', 'sp', 'csp', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'identified', 'identifier', 'note'];

    public $census;
    public array $censusOptions = [];
    public array $data = [];
    public array $filters = ['trap' => '', 'csp' => '', 'code' => 'all', 'identified' => 'all'];
    public array $numericValues = ['count' => '', 'seeds' => '', 'viability' => '', 'fragments' => ''];
    public array $numericOperators = ['count' => '=', 'seeds' => '=', 'viability' => '=', 'fragments' => '='];
    public array $operatorOptions = ['>', '≧', '=', '≦', '<'];
    public string $sortField = 'trap';
    public string $sortDirection = 'asc';
    public int $page = 1;
    public int $perPage = 50;
    public int $total = 0;
    public int $totalPages = 1;

    public function mount(): void
    {
        // Only load census metadata; formal rows are always scoped to one census.
        $this->censusOptions = FsSeedsDateinfo::query()
            ->whereIn('census', FsSeedsFulldata::query()->select('census'))
            ->orderByDesc('census')->get(['census', 'date'])->toArray();
        $this->census = $this->censusOptions[0]['census'] ?? null;
        $this->loadData();
    }

    public function changeCensus(): void
    {
        $this->reset('filters', 'numericValues', 'numericOperators', 'sortField', 'sortDirection');
        $this->search();
    }

    public function search(): void
    {
        $this->page = 1;
        $this->loadData();
    }

    public function previousPage(): void
    {
        $this->goToPage($this->page - 1);
    }

    public function nextPage(): void
    {
        $this->goToPage($this->page + 1);
    }

    public function goToPage($page): void
    {
        $this->page = max(1, min((int) $page, $this->totalPages));
        $this->loadData();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::COLUMNS, true)) {
            return;
        }
        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->search();
    }

    public function sortIndicator(string $field): string
    {
        return $this->sortField === $field ? ($this->sortDirection === 'asc' ? ' ▲' : ' ▼') : '';
    }

    private function loadData(): void
    {
        $query = FsSeedsFulldata::query()->where('census', $this->census);
        if (trim($this->filters['trap']) !== '') {
            $query->where('trap', SeedTrap::normalize($this->filters['trap']));
        }
        if (trim($this->filters['csp']) !== '') {
            $query->where('csp', 'like', '%'.trim($this->filters['csp']).'%');
        }
        if ($this->filters['code'] !== 'all') {
            $query->where('code', $this->filters['code']);
        }
        if (in_array($this->filters['identified'] ?? 'all', ['Y', 'N'], true)) {
            $query->where('identified', $this->filters['identified']);
        }
        $operators = ['>' => '>', '≧' => '>=', '=' => '=', '≦' => '<=', '<' => '<'];
        foreach (['count', 'seeds', 'viability', 'fragments'] as $field) {
            $value = trim($this->numericValues[$field] ?? '');
            $operator = $operators[$this->numericOperators[$field] ?? ''] ?? null;
            if ($value !== '' && is_numeric($value) && is_finite((float) $value) && $operator !== null) {
                // Keep NA and blank special values out of numeric comparisons.
                $query->whereRaw("`{$field}` REGEXP '^-?[0-9]+([.][0-9]+)?$'")
                    ->whereRaw("CAST(`{$field}` AS DECIMAL(20,6)) {$operator} ?", [(float) $value]);
            }
        }
        $this->perPage = 50;
        $this->total = (clone $query)->count();
        $this->totalPages = max(1, (int) ceil($this->total / $this->perPage));
        $this->page = max(1, min($this->page, $this->totalPages));
        $field = in_array($this->sortField, self::COLUMNS, true) ? $this->sortField : 'trap';
        $this->data = $query->select(array_merge(['id'], self::COLUMNS))
            ->orderBy($field, $this->sortDirection === 'desc' ? 'desc' : 'asc')
            ->orderBy('trap')->orderBy('csp')->orderBy('code')->orderBy('id')
            ->offset(($this->page - 1) * $this->perPage)->limit($this->perPage)->get()->toArray();
    }

    public function render()
    {
        return view('livewire.fushan.seeds-census-dataviewer');
    }
}
