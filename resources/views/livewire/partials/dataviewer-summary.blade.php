@props([
    'title',
    'latestLabel' => null,
    'latestValue' => null,
    'total' => 0,
    'showTotal' => true,
])

<div class="dataviewer-summary">
    <h2>{{ $title }}</h2>
    <div class="dataviewer-summary__meta">
        @if($latestLabel)
            <span>{{ $latestLabel }}：{{ $latestValue }}</span>
        @endif
        @if($showTotal)
            <span>共 {{ number_format($total) }} 筆</span>
        @endif
    </div>
</div>
