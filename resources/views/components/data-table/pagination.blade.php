@props([
    'records',
    'total' => null,
])

<nav class="data-table-pagination" aria-label="資料表分頁">
    <span class="data-table-pagination__meta">每頁 {{ $records->perPage() }} 筆</span>
    <span class="data-table-pagination__meta">共 {{ number_format($total ?? $records->total()) }} 筆</span>
    <span class="data-table-pagination__meta">第 {{ $records->currentPage() }} / {{ $records->lastPage() }} 頁</span>

    @if ($records->onFirstPage())
        <span class="data-table-pagination__button is-disabled" aria-disabled="true">上一頁</span>
    @else
        <a class="data-table-pagination__button workspace-button-link" href="{{ $records->previousPageUrl() }}">上一頁</a>
    @endif

    @if ($records->hasMorePages())
        <a class="data-table-pagination__button workspace-button-link" href="{{ $records->nextPageUrl() }}">下一頁</a>
    @else
        <span class="data-table-pagination__button is-disabled" aria-disabled="true">下一頁</span>
    @endif

    <form class="data-table-pagination__jump" method="GET" action="{{ url()->current() }}">
        @foreach (request()->except('page') as $name => $value)
            @if (is_scalar($value))
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        <label for="{{ $attributes->get('select-id', 'data-table-page') }}">跳至</label>
        <select id="{{ $attributes->get('select-id', 'data-table-page') }}" name="page" class="data-table-pagination__select">
            @for($targetPage = 1; $targetPage <= $records->lastPage(); $targetPage++)
                <option value="{{ $targetPage }}" @selected($targetPage === $records->currentPage())>{{ $targetPage }}</option>
            @endfor
        </select>
        <button type="submit" class="data-table-pagination__go">前往</button>
    </form>
</nav>
