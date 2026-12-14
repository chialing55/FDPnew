@props([
    'title', 'statusNote', 'hasCompared' => false, 'eligible' => 0,
    'differenceCount' => 0, 'rows' => [], 'page' => 1, 'lastPage' => 1, 'comparisonError' => '',
])

<x-data-entry.comparison :comparison-error="$comparisonError" :title="$title" :status-note="$statusNote" :has-compared="$hasCompared"
    :eligible="$eligible" :difference-count="$differenceCount" :rows="$rows" :page="$page" :last-page="$lastPage"
    :display-columns="config('data-comparison.tree.displayColumns')">
    @isset($summary)<x-slot:summary>{{ $summary }}</x-slot:summary>@endisset
</x-data-entry.comparison>
