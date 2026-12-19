@props([
    'id',
    'title' => '特殊修改',
    'variant' => 'default',
    'closeLabel' => null,
])

<dialog id="{{ $id }}" {{ $attributes->class(['data-entry-special-modification', 'data-entry-special-modification--fields' => $variant === 'fields']) }} data-data-entry-special-modification>
    <section class="text_box workspace-content-panel data-entry-special-modification__panel">
        <header class="data-entry-special-modification__header">
            <div class="data-entry-special-modification__heading">
                <h2>{{ $title }}</h2>
                @if ($variant === 'fields')<span>{{ $note ?? '' }}</span>@endif
            </div>
            <button type="button" class="data-entry-special-modification__close"
                data-data-entry-special-close="{{ $id }}" aria-label="關閉">{{ $closeLabel ?? ($variant === 'fields' ? 'X' : '×') }}</button>
        </header>
        @if ($variant !== 'fields')
            <hr>
            {{ $note ?? '' }}
        @endif
        <div class="data-entry-special-modification__content">
            {{ $slot }}
        </div>
    </section>
</dialog>
