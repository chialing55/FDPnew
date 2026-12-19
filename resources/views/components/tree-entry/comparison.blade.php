@props([
    'title', 'statusNote', 'hasCompared' => false, 'eligible' => 0,
    'differenceCount' => 0, 'rows' => [], 'page' => 1, 'lastPage' => 1, 'comparisonError' => '',
])

{{-- 可能已棄用，待確認：目前沒有頁面使用 <x-tree-entry.comparison>，GEO-TREES、哈盆溪已改用 <x-data-entry.comparison>。
     見 docs/data-management/research/shared/tree/README.md 待辦。 --}}
<x-data-entry.comparison :comparison-error="$comparisonError" :title="$title" :status-note="$statusNote" :has-compared="$hasCompared"
    :eligible="$eligible" :difference-count="$differenceCount" :rows="$rows" :page="$page" :last-page="$lastPage"
    :display-columns="config('data-comparison.tree.displayColumns')">
    @isset($summary)
        <x-slot:summary>{{ $summary }}</x-slot:summary>
    @endisset
</x-data-entry.comparison>
