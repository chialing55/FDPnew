@props([
    'id',
    'title' => '特殊修改',
])

<dialog id="{{ $id }}" class="data-entry-special-modification" data-data-entry-special-modification>
    <section class="text_box workspace-content-panel data-entry-special-modification__panel">
        <header class="data-entry-special-modification__header">
            <h2>{{ $title }}</h2>
            <button type="button" class="data-entry-special-modification__close"
                data-data-entry-special-close="{{ $id }}" aria-label="關閉">&times;</button>
        </header>
        <hr>
        {{ $note ?? '' }}
        <div class="data-entry-special-modification__content">
            {{ $slot }}
        </div>
    </section>
</dialog>
