@props([
    'title' => null,
    'collapsible' => false,
    'open' => true,
])

<section {{ $attributes->class(['text_box', 'workspace-content-panel', 'tree-entry-panel']) }}>
    @if ($title)
        <h6>{{ $title }}</h6>
        <hr>
    @endif

    @isset($reminders)
        <x-data-entry.note>
            {{ $reminders }}
        </x-data-entry.note>
    @endisset

    {{ $slot }}
</section>
