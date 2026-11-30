@props([
    'id',
    'previousLabel' => '上一頁',
    'nextLabel' => '下一頁',
    'previousClass' => '',
    'nextClass' => '',
])

<span id="{{ $id }}-page" class="pagenote" data-handsontable-pagination-label></span>
<span class="workspace-unit-navigation workspace-grid-pagination-navigation"
    data-handsontable-pagination-navigation>
    <button id="{{ $id }}-previous" type="button"
        @class(['workspace-unit-navigation-item', 'workspace-unit-navigation-control', $previousClass])
        data-handsontable-pagination-previous>{{ $previousLabel }}</button>
    <button id="{{ $id }}-next" type="button"
        @class(['workspace-unit-navigation-item', 'workspace-unit-navigation-control', $nextClass])
        data-handsontable-pagination-next>{{ $nextLabel }}</button>
</span>
