@props([
    'idPrefix',
    'dateOptions',
    'selectedStartCensus' => null,
    'selectedEndCensus' => null,
    'emptyLabel' => '尚無可用資料',
    'action' => null,
])

<form method="GET" action="{{ $action ?? url()->current() }}" class="research-output-range-form">
    <label class="research-output-range-field" for="{{ $idPrefix }}-start-census">
        <span>從</span>
        <select id="{{ $idPrefix }}-start-census" name="start_census" class="fs100">
            @forelse ($dateOptions as $option)
                <option value="{{ $option['census'] }}" @selected((string) $option['census'] === (string) $selectedStartCensus)>
                    {{ $option['label'] }}
                </option>
            @empty
                <option value="">{{ $emptyLabel }}</option>
            @endforelse
        </select>
    </label>

    <label class="research-output-range-field" for="{{ $idPrefix }}-end-census">
        <span>到</span>
        <select id="{{ $idPrefix }}-end-census" name="end_census" class="fs100">
            @forelse ($dateOptions as $option)
                <option value="{{ $option['census'] }}" @selected((string) $option['census'] === (string) $selectedEndCensus)>
                    {{ $option['label'] }}
                </option>
            @empty
                <option value="">{{ $emptyLabel }}</option>
            @endforelse
        </select>
    </label>

    <button type="submit" class="datasavebutton" @disabled(count($dateOptions) === 0)>套用</button>
</form>
