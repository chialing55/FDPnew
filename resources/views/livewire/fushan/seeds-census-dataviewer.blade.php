<div class="workspace-content-body workspace-content-body--table-width">
    @include('livewire.partials.dataviewer-styles')
    <section class="text_box workspace-grid-panel--table-width">
        <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>
        @include('livewire.partials.dataviewer-summary', [
            'title' => '福山種子雨資料檢視', 'latestLabel' => '最新調查期',
            'latestValue' => isset($censusOptions[0]) ? $censusOptions[0]['census'].'（'.$censusOptions[0]['date'].'）' : '尚無正式資料',
            'total' => $total,
        ])
        <hr>
        <div class="workspace-action-row">
            <label for="seeds-viewer-census">調查期 census</label>
            <select id="seeds-viewer-census" wire:model="census" wire:change="changeCensus">
                @forelse ($censusOptions as $option)
                    <option value="{{ $option['census'] }}">{{ $option['census'] }}：{{ $option['date'] }}</option>
                @empty
                    <option value="">尚無正式資料</option>
                @endforelse
            </select>
        </div>
        <div class="dataviewer-help">每次只查詢所選 census 的正式資料，包含 nothing 與 UNKNOWN。Trap 可輸入不補零的網號；種類採包含查詢。點選欄名可排序，數量篩選不含 NA 或空白值。</div>
        <x-data-table.livewire-pagination :per-page="$perPage" :total="$total" :page="$page" :total-pages="$totalPages" />
        <div class="data-table-wrap">
            <table class="tablesorter dataviewer-table">
                <thead>
                    <tr>
                        @foreach (['census', 'trap', 'sp', 'csp', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'identified', 'identifier', 'note'] as $field)
                            <th>@include('livewire.partials.dataviewer-sortable-heading', ['field' => $field, 'label' => $field])</th>
                        @endforeach
                    </tr>
                    <tr>
                        <td></td>
                        <td><input type="text" class="fs100 dataviewer-filter--identifier" wire:model="filters.trap" wire:change="search" wire:keydown.enter="search" aria-label="Trap 篩選"></td>
                        <td></td>
                        <td><input type="text" class="fs100 dataviewer-filter--identifier" wire:model="filters.csp" wire:change="search" wire:keydown.enter="search" aria-label="種類篩選"></td>
                        <td>@include('livewire.partials.select-filter', ['model' => 'filters.code', 'options' => [1, 2, 3, 4, 5, 6]])</td>
                        @foreach (['count', 'seeds', 'viability', 'fragments'] as $field)
                            <td>@include('livewire.partials.numeric-filter', ['operatorModel' => 'numericOperators.'.$field, 'valueModel' => 'numericValues.'.$field])</td>
                        @endforeach
                        <td></td>
                        <td>@include('livewire.partials.select-filter', ['model' => 'filters.identified', 'options' => ['Y', 'N']])</td>
                        <td></td><td></td>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $row)
                        <tr wire:key="seeds-census-row-{{ $row['id'] }}">
                            @foreach (['census', 'trap', 'sp', 'csp', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'identified', 'identifier', 'note'] as $field)
                                <td @class(['data-table-cell--note' => $field === 'note'])>{{ $row[$field] }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="13" class="data-table-empty">目前沒有符合條件的資料。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
