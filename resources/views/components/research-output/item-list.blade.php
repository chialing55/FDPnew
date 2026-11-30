@props([
    'items',
    'hasAppliedRange' => false,
    'emptyMessage' => '請先選擇資料範圍並按「套用」，再開啟各項研究成果。',
    'loadingMessage' => '點開後載入資料與圖檔。',
])

@if (! $hasAppliedRange)
    <p class="research-output-empty-message">{{ $emptyMessage }}</p>
@else
    <div class="research-output-list">
        @foreach ($items as $item)
            <details class="research-output-item js-research-output-detail" data-item="{{ $item['key'] }}">
                <summary>{{ $loop->iteration }}. {{ $item['label'] }}</summary>
                <div class="research-output-item__body js-research-output-body">
                    <p class="research-output-loading-message">{{ $loadingMessage }}</p>
                </div>
            </details>
        @endforeach
    </div>
@endif
