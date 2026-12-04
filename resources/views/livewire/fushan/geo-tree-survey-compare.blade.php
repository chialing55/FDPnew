<div>
    <x-tree-entry.comparison title="GEO-TREES 資料比對" :status-note="$statusNote"
        :has-compared="$hasCompared" :eligible="$eligible" :difference-count="$differenceCount"
        :rows="$rows" :page="$page" :last-page="$lastPage">
        <x-slot:summary>
            <p>可輸入資料共 {{ $eligible }} 筆；M 與 -- 共 {{ $locked }} 筆已排除。</p>
        </x-slot:summary>
    </x-tree-entry.comparison>
</div>
