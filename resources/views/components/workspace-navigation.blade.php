@props([
    'items',
    'active' => null,
    'activeChild' => null,
    'part' => 'primary',
])

@php
    $isAdmin = (int) (auth()->user()?->is_admin ?? 0) === 1;
@endphp

@if($part === 'primary')
    <div class="headerlist iflex">
        @foreach($items as $item)
            @continue(($item['admin'] ?? false) && !$isAdmin)
            @php
                $classes = array_filter([
                    'list',
                    $item['class'] ?? null,
                    $item['clickable'] ?? false ? 'listlink' : null,
                    $item['admin'] ?? false ? 'admin-only-link' : null,
                    $active === $item['key'] ? 'now' : null,
                ]);
            @endphp
            <div class="{{ implode(' ', $classes) }}" @if(isset($item['type'])) type="{{ $item['type'] }}" @endif @if(isset($item['dataUrl'])) data-url="{{ $item['dataUrl'] }}" @endif>
                @if(isset($item['url']))
                    <a @class([$item['linkClass'] ?? null]) href="{{ $item['url'] }}">{{ $item['label'] }}<hr></a>
                @else
                    {{ $item['label'] }}<hr>
                @endif
            </div>
        @endforeach
    </div>
@else
    @foreach($items as $item)
        @continue(($item['admin'] ?? false) && !$isAdmin)
        @continue(empty($item['children']))
        <div class="listinner {{ $item['class'] }}inner">
            @foreach($item['children'] as $child)
                @continue(($child['admin'] ?? false) && !$isAdmin)
                @php
                    $classes = array_filter([
                        'innerlist',
                        $child['class'] ?? null,
                        $child['clickable'] ?? true ? 'listlink' : null,
                        $child['admin'] ?? false ? 'admin-only-link' : null,
                        $activeChild === $child['key'] ? 'now' : null,
                    ]);
                @endphp
                <li class="{{ implode(' ', $classes) }}" @if(isset($child['type'])) type="{{ $child['type'] }}" @endif @if(isset($child['dataUrl'])) data-url="{{ $child['dataUrl'] }}" @endif>
                    @if(isset($child['url']))
                        <a @class([$child['linkClass'] ?? null]) href="{{ $child['url'] }}">{{ $child['label'] }}</a>
                    @else
                        {{ $child['label'] }}
                    @endif
                    @if($loop->last)<hr>@endif
                </li>
            @endforeach
        </div>
    @endforeach
@endif
