<div class="workspace-content-body workspace-content-body--table-width">
    @include('livewire.partials.dataviewer-styles')
    <section class="text_box workspace-grid-panel--table-width">
        <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>
        <div class="dataviewer-tabs" role="tablist" aria-label="樣區">
            @foreach ($plots as $code => $name)
                <button type="button" role="tab" aria-selected="{{ $plot === $code ? 'true' : 'false' }}"
                    @class(['dataviewer-tab', 'is-active' => $plot === $code])
                    wire:key="plot-{{ $code }}" wire:click="switchPlot('{{ $code }}')">{{ $name }}</button>
            @endforeach
        </div>
        @include('livewire.partials.dataviewer-summary', [
            'title' => ($plots[$plot] ?? $plot).'樹木健康資料檢視'.($singleTag !== '' ? '｜編號 '.$singleTag : ''),
            'latestLabel' => '最新調查年度', 'latestValue' => $latestYear, 'total' => $total,
        ])
        <hr>
        @if ($singleTag !== '')
            <div class="workspace-action-row"><button type="button" wire:click="showList">返回清單</button></div>
            <div class="dataviewer-help">顯示編號 {{ $singleTag }} 全部分枝的歷年資料，預設依分枝、年度排列；點選欄名可排序。</div>
        @else
            <div class="dataviewer-help">顯示清理後的正式資料。以「年度」選單檢視單一年度；點選編號可檢視該編號全部分枝的歷年資料。編號採前綴查詢，樹種採包含查詢；點選欄名可排序。</div>
        @endif
        <x-data-table.livewire-pagination :per-page="$perPage" :total="$total" :page="$page" :total-pages="$totalPages" />
        <div class="data-table-wrap">
            <table class="tablesorter dataviewer-table dataviewer-table--vertical-headings" wire:key="njs-mortality-viewer-{{ $plot }}-{{ $singleTag !== '' ? 'single' : 'list' }}">
                <thead>
                    <tr>
                        @foreach ($columns as $field => [$column, $label, $filter])
                            <th @class(['dataviewer-note-column' => $field === 'note'])>
                                @if ($field === 'note')
                                    {{ $label }}
                                @else
                                    <span @class(['dataviewer-heading--vertical' => preg_match('/\p{Han}/u', $label) === 1])>
                                        @include('livewire.partials.dataviewer-sortable-heading', ['field' => $field, 'label' => $label])
                                    </span>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                    @if ($singleTag === '')
                        <tr>
                            @foreach ($columns as $field => [$column, $label, $filter])
                                <td>
                                    @if ($filter === 'numeric')
                                        @include('livewire.partials.numeric-filter', ['operatorModel' => 'numericOperators.'.$field, 'valueModel' => 'numericValues.'.$field, 'stacked' => true])
                                    @elseif (in_array($filter, ['select', 'status'], true))
                                        @include('livewire.partials.select-filter', ['model' => 'filters.'.$field, 'options' => $options[$field], 'width' => $filter === 'status' ? '60px' : null])
                                    @elseif ($filter !== null)
                                        <input type="text" class="fs100 dataviewer-filter--identifier" wire:model="filters.{{ $field }}" wire:change="search" wire:keydown.enter="search" placeholder="all" aria-label="{{ $label }}">
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $previous = $loop->first ? null : $rows[$loop->index - 1];
                            $isNewGroup = $previous !== null && ($singleTag !== ''
                                ? $sortField === 'branch_no' && $previous['branch_no'] !== $row['branch_no']
                                : $sortField === 'tag' && $previous['tag'] !== $row['tag'] && ($filters['year'] ?? 'all') === 'all');
                        @endphp
                        <tr wire:key="njs-mortality-row-{{ $row['id'] }}" @class(['dataviewer-period-start' => $isNewGroup])>
                            @foreach ($columns as $field => $definition)
                                <td @class(['data-table-cell--note' => $field === 'note', 'data-table-cell--nowrap' => in_array($field, ['species', 'survey_date'], true)])>
                                    @if ($field === 'tag' && $singleTag === '')
                                        <a href="#" wire:click.prevent="showTag(@js((string) $row['tag']))" title="檢視此編號的歷年資料">{{ $row['tag'] }}</a>
                                    @else
                                        {{ $row[$field] }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td class="data-table-empty" colspan="{{ count($columns) }}">目前沒有符合條件的資料。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
