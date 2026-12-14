<x-data-entry.comparison title="GEO-TREES 資料比對" :status-note="$statusNote" :comparison-error="$comparisonError"
    :has-compared="$hasCompared" :eligible="$eligible" :difference-count="$differenceCount"
    :display-columns="config('data-comparison.tree.displayColumns')" :rows="$rows" :page="$page" :last-page="$lastPage">
    <x-slot:summary>
        <p>可輸入資料共 {{ $eligible }} 筆；M 與 -- 共 {{ $locked }} 筆已排除。</p>
    </x-slot:summary>
</x-data-entry.comparison>
