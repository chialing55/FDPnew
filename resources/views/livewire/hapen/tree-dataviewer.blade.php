<div class="workspace-content-body workspace-content-body--table-width">
    @include('livewire.partials.dataviewer-styles')
    <section class="text_box workspace-grid-panel--table-width">
        <div class="loading-container" wire:loading.class="visible"><div class="loading-spinner"></div></div>
        @include('livewire.partials.dataviewer-summary', [
            'title' => '福山哈盆溪每木資料檢視',
            'latestLabel' => '調查年度', 'latestValue' => '1999', 'total' => $total,
        ])
        <hr>
        <div class="dataviewer-help">顯示上傳處理後的歷史資料；tag 採前綴查詢，csp 採包含查詢。可點選欄名排序，note 僅顯示、不篩選。</div>
        <x-data-table.livewire-pagination :per-page="$perPage" :total="$total" :page="$page" :total-pages="$totalPages" />
        <div class="data-table-wrap">
            <table class="tablesorter dataviewer-table">
                <thead>
                    <tr>
                        @foreach (['qx' => 'qx', 'qy' => 'qy', 'subquad' => 'subquad', 'subqx' => 'subqx', 'subqy' => 'subqy', 'tag' => 'tag', 'branch' => 'b', 'csp' => 'csp', 'dbh' => 'dbh', 'H' => 'H'] as $field => $label)
                            <th>@include('livewire.partials.dataviewer-sortable-heading', ['field' => $field, 'label' => $label])</th>
                        @endforeach
                        <th class="dataviewer-note-column">note</th>
                    </tr>
                    <tr>
                        @foreach (['qx', 'qy', 'subquad', 'subqx', 'subqy'] as $field)
                            <td>@include('livewire.partials.select-filter', ['model' => 'filters.'.$field, 'options' => $options[$field] ?? []])</td>
                        @endforeach
                        <td><input type="text" class="fs100 dataviewer-filter--identifier" wire:model="filters.tag" wire:change="search" wire:keydown.enter="search" placeholder="all"></td>
                        <td>@include('livewire.partials.select-filter', ['model' => 'filters.branch', 'options' => $options['branch'] ?? []])</td>
                        <td><input type="text" class="fs100 dataviewer-filter--identifier" wire:model="filters.csp" wire:change="search" wire:keydown.enter="search" placeholder="all"></td>
                        @foreach (['dbh', 'H'] as $field)
                            <td>@include('livewire.partials.numeric-filter', ['operatorModel' => 'numericOperators.'.$field, 'valueModel' => 'numericValues.'.$field])</td>
                        @endforeach
                        <td></td>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $row)
                        <tr wire:key="hapen-tree-viewer-{{ $row['id'] }}-{{ $loop->index }}">
                            @foreach (['qx', 'qy', 'subquad', 'subqx', 'subqy', 'tag', 'branch', 'csp', 'dbh', 'H'] as $field)
                                <td>{{ $row[$field] }}</td>
                            @endforeach
                            <td class="data-table-cell--note">{{ $row['note'] }}</td>
                        </tr>
                    @empty
                        <tr><td class="data-table-empty" colspan="11">目前沒有符合條件的資料。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
