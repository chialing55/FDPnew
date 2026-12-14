<x-data-entry.comparison title="福山哈盆溪每木資料比對" :status-note="$statusNote" :comparison-error="$comparisonError"
    :has-compared="$hasCompared" :eligible="$eligible" :difference-count="$differenceCount"
    :display-columns="config('data-comparison.tree.displayColumns')" :rows="$rows" :page="$page" :last-page="$lastPage" />
