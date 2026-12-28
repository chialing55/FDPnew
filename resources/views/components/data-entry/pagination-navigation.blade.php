@props([
    'id',
    'previousLabel' => '上一頁',
    'nextLabel' => '下一頁',
    'previousClass' => '',
    'nextClass' => '',
    'suffix' => '',
])

<span id="{{ $id }}-page{{ $suffix }}" class="pagenote" data-handsontable-pagination-label></span>
<span class="workspace-unit-navigation workspace-grid-pagination-navigation"
    data-handsontable-pagination-navigation>
    <button id="{{ $id }}-previous{{ $suffix }}" type="button"
        @class(['workspace-unit-navigation-item', 'workspace-unit-navigation-control', 'workspace-unit-navigation-previous', $previousClass])
        data-handsontable-pagination-previous>{{ $previousLabel }}</button>
    <button id="{{ $id }}-next{{ $suffix }}" type="button"
        @class(['workspace-unit-navigation-item', 'workspace-unit-navigation-control', 'workspace-unit-navigation-next', $nextClass])
        data-handsontable-pagination-next>{{ $nextLabel }}</button>
</span>
