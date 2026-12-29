<?php

namespace App\Http\Livewire\Nanjenshan;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** 南仁山樹木健康資料檢視：清理後的正式資料，以樣區分頁籤，可切換為單一編號的歷年資料。 */
class MortalityDataviewer extends Component
{
    /** 欄位 → [資料庫欄位, 顯示名稱, 篩選方式]；依表格順序排列。 */
    private const COLUMNS = [
        'year' => ['r.survey_year', '年度', 'select'],
        'x1' => ['t.x1', 'X1', 'select'],
        'y1' => ['t.y1', 'Y1', 'select'],
        'x2' => ['t.x2', 'X2', 'select'],
        'y2' => ['t.y2', 'Y2', 'select'],
        'tag' => ['t.tag', '編號', 'prefix'],
        'branch_no' => ['s.branch_no', 'b', 'select'],
        'species' => ['t.species_name', '樹種', 'contains'],
        'dbh' => ['s.dbh', 'DBH', 'numeric'],
        'whole_status' => ['r.whole_status', '整株存活狀態', 'status'],
        'branch_status' => ['r.branch_status', '分枝存活狀態', 'status'],
        'living_length' => ['r.living_length', '分枝存活長度', 'numeric'],
        'stem_form' => ['r.stem_form', '主軸形態', 'select'],
        'break_height' => ['r.break_height', '主軸斷點離樹基距離', 'numeric'],
        'leaning' => ['r.leaning', '主軸偏斜', 'numeric'],
        'abnormal_growth' => ['r.abnormal_growth', '異常增生度', 'numeric'],
        'branch_crown' => ['r.branch_crown', '枝冠完整度', 'numeric'],
        'leaf_crown' => ['r.leaf_crown', '葉冠完整度', 'numeric'],
        'direct_light' => ['r.direct_light', '葉冠直射光照度', 'numeric'],
        'climber_type' => ['r.climber_type', '纏繞植物類別', 'select'],
        'climber_cover' => ['r.climber_cover', '纏繞植物覆蓋度', 'numeric'],
        'crown_vine_cover' => ['r.crown_vine_cover', '樹冠被藤覆蓋度', 'numeric'],
        'fungi' => ['r.fungi', '真菌感染有無', 'select'],
        'insect' => ['r.insect', '昆蟲感染有無', 'select'],
        'note' => ['r.note', '備註', null],
        'survey_date' => ['r.survey_date', '調查日期', null],
    ];

    private const OPERATORS = ['>' => '>', '≧' => '>=', '=' => '=', '≦' => '<=', '<' => '<'];

    /** 小數欄位：顯示時不補 0。 */
    private const DECIMALS = ['dbh', 'living_length', 'break_height'];

    public string $plot = 'Lan';

    /** 單一編號檢視的編號；空字串為一般清單。 */
    public string $singleTag = '';

    public array $filters = [];

    public array $numericValues = [];

    public array $numericOperators = [];

    public array $operatorOptions = ['>', '≧', '=', '≦', '<'];

    public string $sortField = 'tag';

    public string $sortDirection = 'asc';

    public int $page = 1;

    public int $perPage = 50;

    public function mount(): void
    {
        $this->resetConditions();
    }

    public function switchPlot(string $plot): void
    {
        if (! array_key_exists($plot, $this->plots())) {
            return;
        }
        $this->plot = $plot;
        $this->resetConditions();
    }

    /** 清除篩選、排序、頁碼與單一編號。 */
    private function resetConditions(): void
    {
        $this->singleTag = '';
        $this->filters = $this->numericValues = $this->numericOperators = [];
        foreach (self::COLUMNS as $field => [, , $filter]) {
            if ($filter === 'numeric') {
                $this->numericValues[$field] = '';
                $this->numericOperators[$field] = '=';
            } elseif ($filter !== null) {
                $this->filters[$field] = in_array($filter, ['select', 'status'], true) ? 'all' : '';
            }
        }
        $this->resetSort('tag');
    }

    public function search(): void
    {
        $this->page = 1;
    }

    /** 檢視單一編號的全部分枝與年度；原篩選條件保留，返回清單時繼續使用。 */
    public function showTag(string $tag): void
    {
        $this->singleTag = trim($tag);
        $this->resetSort('branch_no');
    }

    public function showList(): void
    {
        $this->singleTag = '';
        $this->resetSort('tag');
    }

    private function resetSort(string $field): void
    {
        $this->sortField = $field;
        $this->sortDirection = 'asc';
        $this->page = 1;
    }

    public function previousPage(): void
    {
        $this->page--;
    }

    public function nextPage(): void
    {
        $this->page++;
    }

    public function goToPage($page): void
    {
        $this->page = (int) $page;
    }

    public function sortBy(string $field): void
    {
        if (! array_key_exists($field, self::COLUMNS)) {
            return;
        }
        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->page = 1;
    }

    public function sortIndicator(string $field): string
    {
        return $this->sortField === $field ? ($this->sortDirection === 'asc' ? ' ▲' : ' ▼') : '';
    }

    /** @return array<string, string> 樣區代碼 → 名稱 */
    private function plots(): array
    {
        return DB::connection('njs_mortality')->table('plots')->orderBy('sort_order')->pluck('name', 'code')->all();
    }

    private function baseQuery(): Builder
    {
        return DB::connection('njs_mortality')->table('stem_records as r')
            ->join('stems as s', 's.id', '=', 'r.stem_id')
            ->join('trees as t', 't.id', '=', 's.tree_id')
            ->join('plots as p', 'p.id', '=', 't.plot_id')
            ->where('p.code', $this->plot);
    }

    private function applyFilters(Builder $query): Builder
    {
        foreach (self::COLUMNS as $field => [$column, , $filter]) {
            if ($filter === 'numeric') {
                $value = trim((string) ($this->numericValues[$field] ?? ''));
                $operator = self::OPERATORS[$this->numericOperators[$field] ?? ''] ?? null;
                if (is_numeric($value) && $operator !== null) {
                    $query->where($column, $operator, (float) $value);
                }

                continue;
            }
            $value = trim((string) ($this->filters[$field] ?? ''));
            if ($filter === null || $value === '' || $value === 'all') {
                continue;
            }
            match ($filter) {
                'prefix' => $query->where($column, 'like', addcslashes($value, '%_\\').'%'),
                'contains' => $query->where($column, 'like', '%'.addcslashes($value, '%_\\').'%'),
                // D、M 為全部次數，D1、M2 等為指定次數
                'status' => in_array($value, ['D', 'M'], true)
                    ? $query->where($column, 'like', $value.'%') : $query->where($column, $value),
                default => $query->where($column, $value),
            };
        }

        return $query;
    }

    /** 各下拉選單的選項，以目前樣區的全部資料為範圍。 */
    private function options(): array
    {
        $options = [];
        foreach (self::COLUMNS as $field => [$column, , $filter]) {
            if (! in_array($filter, ['select', 'status'], true)) {
                continue;
            }
            $values = $this->baseQuery()->whereNotNull($column)->distinct()->orderBy($column)->pluck($column)->all();
            if ($filter === 'status') {
                sort($values, SORT_NATURAL);
                $grouped = [];
                foreach ($values as $value) {
                    $letter = substr($value, 0, 1);
                    if (in_array($letter, ['D', 'M'], true)) {
                        $grouped[$letter] ??= ['value' => $letter, 'label' => $letter.'（全部）'];
                    }
                    $grouped[$value] ??= $value;
                }
                $values = array_values($grouped);
            }
            $options[$field] = $values;
        }

        return $options;
    }

    private function displayRow(object $row): array
    {
        $row = (array) $row;
        foreach (self::DECIMALS as $field) {
            $row[$field] = $row[$field] === null ? null : (string) (float) $row[$field];
        }
        if ($row['break_height'] === null && in_array($row['stem_form'], ['S', 'P', 'U'], true)) {
            $row['break_height'] = 'N';
        }

        return $row;
    }

    public function render()
    {
        $single = $this->singleTag !== '';
        $query = $this->baseQuery();
        $single ? $query->where('t.tag', $this->singleTag) : $this->applyFilters($query);

        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $this->page = max(1, min($this->page, $totalPages));

        foreach (self::COLUMNS as $field => [$column]) {
            $query->addSelect("{$column} as {$field}");
        }
        $field = array_key_exists($this->sortField, self::COLUMNS) ? $this->sortField : 'tag';
        $rows = $query->addSelect('r.id')
            ->orderBy(self::COLUMNS[$field][0], $this->sortDirection === 'desc' ? 'desc' : 'asc')
            ->orderBy('t.tag')->orderBy('s.branch_no')->orderBy('r.survey_year')
            ->offset(($this->page - 1) * $this->perPage)->limit($this->perPage)->get()
            ->map(fn (object $row): array => $this->displayRow($row))->all();

        $plots = $this->plots();

        return view('livewire.nanjenshan.mortality-dataviewer', [
            'plots' => $plots,
            'columns' => self::COLUMNS,
            'options' => $single ? [] : $this->options(),
            'rows' => $rows,
            'total' => $total,
            'totalPages' => $totalPages,
            'latestYear' => $this->baseQuery()->max('r.survey_year') ?? '尚無資料',
        ]);
    }
}
