@props([
    'perPage',
    'total',
    'page',
    'totalPages',
])

<nav class="data-table-pagination" aria-label="資料表分頁">
    <span class="data-table-pagination__meta">每頁 {{ $perPage }} 筆</span>
    <span class="data-table-pagination__meta">共 {{ number_format($total) }} 筆</span>
    <span class="data-table-pagination__meta">第 {{ $page }} / {{ $totalPages }} 頁</span>
    <button type="button" class="data-table-pagination__button" wire:click="previousPage" @disabled($page <= 1)>上一頁</button>
    <button type="button" class="data-table-pagination__button" wire:click="nextPage" @disabled($page >= $totalPages)>下一頁</button>
    <label class="data-table-pagination__jump">
        <span>跳至</span>
        <select class="data-table-pagination__select" wire:change="goToPage($event.target.value)">
            @for($targetPage = 1; $targetPage <= $totalPages; $targetPage++)
                <option value="{{ $targetPage }}" @selected($targetPage === $page)>{{ $targetPage }}</option>
            @endfor
        </select>
    </label>
</nav>
