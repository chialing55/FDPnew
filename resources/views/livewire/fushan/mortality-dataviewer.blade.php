<div class="workspace-content-body workspace-content-body--table-width">
    @include('livewire.partials.dataviewer-styles')
    @php
        // 欄位 → [欄名, 篩選方式, 篩選屬性, 選項或數值屬性]
        $columns = [
            'map' => ['map', 'select', 'map', $maps],
            'year' => ['year', 'select', 'year', $yearOptions],
            'date' => ['date', null, null, null],
            'stemid' => ['stemid', 'datalist', 'stemid', $stemidOptions],
            'species' => ['csp', 'datalist', 'species', $speciesOptions],
            'qx' => ['qx', 'select', 'qx', $qxOptions],
            'qy' => ['qy', 'select', 'qy', $qyOptions],
            'dbh' => ['DBH', 'numeric', 'dbhOperator', 'dbhValue'],
            'status' => ['Status', 'select', 'status', $statusOptions],
            'mode' => ['Mode', 'select', 'mode', $modeOptions],
            'living_length' => ['Living length', null, null, null],
            'branches' => ['Branches', 'numeric', 'branchesOperator', 'branchesValue'],
            'illumination' => ['Illumination', 'select', 'illumination', $illuminationOptions],
            'leaning' => ['Leaning', null, null, null],
            'liana' => ['Liana', 'select', 'liana', $lianaOptions],
            'fungi' => ['Fungi', 'select', 'fungi', $fungiOptions],
            'wounded_stem' => ['Wounded stem', 'select', 'woundedStem', $woundedStemOptions],
            'deformity' => ['Deformity', 'select', 'deformity', $deformityOptions],
            'rotten' => ['Rotten', 'select', 'rotten', $rottenOptions],
            'leaves' => ['Leaves', 'numeric', 'leavesOperator', 'leavesValue'],
            'leaf_damage' => ['Leaf damage', 'select', 'leafDamage', $leafDamageOptions],
            'comments' => ['comments', null, null, null],
        ];
    @endphp

    <section class="text_box workspace-grid-panel--table-width">
        <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>
        @include('livewire.partials.dataviewer-summary', [
            'title' => '死亡率調查資料檢視',
            'latestLabel' => '最新調查年度', 'latestValue' => $latestSurveyYear, 'total' => $total,
        ])
        <hr>
        <div class="dataviewer-help">stemid 與種類可輸入部分文字查詢；點選欄名可排序，csp 與 comments 除外。</div>
        <x-data-table.livewire-pagination :per-page="$perPage" :total="$total" :page="$page" :total-pages="$totalPages" />

        <div class="data-table-wrap">
            <table id="fs-mortality-dataviewer-table" class="tablesorter dataviewer-table dataviewer-table--vertical-headings">
                <thead>
                    <tr>
                        @foreach ($columns as $field => [$label])
                            <th @class(['dataviewer-note-column' => $field === 'comments'])>
                                @if (in_array($field, ['species', 'comments'], true))
                                    {{ $label }}
                                @else
                                    <span @class(['dataviewer-heading--rotated' => strlen($label) > 4 && $field !== 'stemid'])>
                                        @include('livewire.partials.dataviewer-sortable-heading', ['field' => $field, 'label' => $label])
                                    </span>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach ($columns as $field => [$label, $filter, $model, $source])
                            <td>
                                @if ($filter === 'select')
                                    @include('livewire.partials.select-filter', ['model' => $model, 'options' => $source])
                                @elseif ($filter === 'datalist')
                                    @include('livewire.partials.datalist-filter', ['model' => $model, 'options' => $source, 'listId' => 'mortality-'.$field.'-options'])
                                @elseif ($filter === 'numeric')
                                    @include('livewire.partials.numeric-filter', ['operatorModel' => $model, 'valueModel' => $source, 'stacked' => true])
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $row)
                        @php
                            $isNewMap = !$loop->first && $sortField === 'map' && $row['map'] !== $data[$loop->index - 1]['map'];
                        @endphp
                        <tr wire:key="fs-mortality-row-{{ $row['id'] }}" @class(['dataviewer-period-start' => $isNewMap])>
                            @foreach ($columns as $field => $definition)
                                <td @class([
                                    'data-table-cell--note' => $field === 'comments',
                                    'data-table-cell--nowrap' => in_array($field, ['date', 'stemid', 'species'], true),
                                ])>{{ $row[$field] }}</td>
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
