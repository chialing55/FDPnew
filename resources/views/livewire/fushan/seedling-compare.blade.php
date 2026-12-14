<x-data-entry.comparison title="福山小苗資料比對" :status-note="$statusNote" :comparison-error="$comparisonError" :has-compared="$hasCompared"
    :eligible="$eligible" :difference-count="$differenceCount" :rows="$rows" :page="$page" :last-page="$lastPage"
    :display-columns="config('data-comparison.seedlingDisplayColumns')">
    <x-slot:summary>
        <p>可比對資料：環境 {{ $counts['environment'] ?? 0 }} 筆、小苗（含新增苗）{{ $counts['record'] ?? 0 }} 筆、撿到環 {{ $counts['ring'] ?? 0 }} 筆。</p>
    </x-slot:summary>
</x-data-entry.comparison>
