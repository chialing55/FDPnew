<?php

namespace App\Http\Livewire\Hapen;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class TreeDataviewer extends Component
{
    private const COLUMNS = [
        'tag' => 's.tag', 'branch' => 's.branch', 'qx' => 'b.qx', 'qy' => 'b.qy',
        'subquad' => 'b.subquad', 'subqx' => 'b.subqx', 'subqy' => 'b.subqy',
        'csp' => "CASE WHEN b.spcode = 'UNKUNK' THEN 'unknown' ELSE p.common_name_c END",
        'dbh' => 's.dbh', 'H' => 's.H',
    ];

    private const SELECT_FIELDS = ['branch', 'qx', 'qy', 'subquad', 'subqx', 'subqy'];

    public array $data = [];

    public array $options = [];

    public array $filters = ['tag' => '', 'csp' => '', 'branch' => 'all', 'qx' => 'all', 'qy' => 'all', 'subquad' => 'all', 'subqx' => 'all', 'subqy' => 'all'];

    public array $numericValues = ['dbh' => '', 'H' => ''];

    public array $numericOperators = ['dbh' => '=', 'H' => '='];

    public array $operatorOptions = ['>', '≧', '=', '≦', '<'];

    public string $sortField = 'qx';

    public string $sortDirection = 'asc';

    public int $page = 1;

    public int $perPage = 50;

    public int $total = 0;

    public int $totalPages = 1;

    public function mount(): void
    {
        foreach (self::SELECT_FIELDS as $field) {
            $column = self::COLUMNS[$field];
            $this->options[$field] = $this->baseQuery()->select($column)->whereNotNull($column)
                ->distinct()->orderBy($column)->pluck($column)->all();
        }
        $this->loadData();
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
        if (! array_key_exists($field, self::COLUMNS)) {
            return;
        }
        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->page = 1;
        $this->loadData();
    }

    public function sortIndicator(string $field): string
    {
        return $this->sortField === $field ? ($this->sortDirection === 'asc' ? ' ▲' : ' ▼') : '';
    }

    private function baseQuery(): Builder
    {
        return DB::connection('hapen_tree')->table('fs2ha_survey1999 as s')
            ->leftJoin('fs2ha_base as b', 'b.tag', '=', 's.tag')
            ->leftJoin('fs2ha_splist as p', 'p.spcode', '=', 'b.spcode');
    }

    private function loadData(): void
    {
        $query = $this->baseQuery();
        foreach (self::SELECT_FIELDS as $field) {
            $value = $this->filters[$field] ?? 'all';
            if ($value !== 'all' && $value !== '') {
                $query->where(self::COLUMNS[$field], $value);
            }
        }
        $tag = trim($this->filters['tag'] ?? '');
        if ($tag !== '' && $tag !== 'all') {
            $query->where('s.tag', 'like', $tag.'%');
        }
        $species = trim($this->filters['csp'] ?? '');
        if ($species !== '' && $species !== 'all') {
            $query->where(DB::raw(self::COLUMNS['csp']), 'like', '%'.$species.'%');
        }
        $operators = ['>' => '>', '≧' => '>=', '=' => '=', '≦' => '<=', '<' => '<'];
        foreach (['dbh', 'H'] as $field) {
            $value = trim($this->numericValues[$field] ?? '');
            $operator = $operators[$this->numericOperators[$field] ?? ''] ?? null;
            if ($value !== '' && is_numeric($value) && is_finite((float) $value) && $operator !== null) {
                $query->where(self::COLUMNS[$field], $operator, (float) $value);
            }
        }
        $this->perPage = 50;
        $this->total = (clone $query)->count();
        $this->totalPages = max(1, (int) ceil($this->total / $this->perPage));
        $this->page = max(1, min($this->page, $this->totalPages));
        $field = array_key_exists($this->sortField, self::COLUMNS) ? $this->sortField : 'qx';
        $this->data = $query->select(['s.id', 's.tag', 's.branch', 'b.qx', 'b.qy', 'b.subquad', 'b.subqx', 'b.subqy', 's.dbh', 's.H', 's.note'])
            ->selectRaw(self::COLUMNS['csp'].' as csp')
            ->orderBy(DB::raw(self::COLUMNS[$field]), $this->sortDirection === 'desc' ? 'desc' : 'asc')
            ->orderBy('b.qx')->orderBy('b.qy')->orderBy('s.tag')->orderBy('s.branch')->orderBy('s.id')
            ->offset(($this->page - 1) * $this->perPage)->limit($this->perPage)->get()
            ->map(fn ($row) => (array) $row)->all();
    }

    public function render()
    {
        return view('livewire.hapen.tree-dataviewer');
    }
}
