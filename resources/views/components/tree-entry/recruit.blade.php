@props([
    'gridId',
    'mainGridId',
    'ready' => true,
    'buttonLabel' => '新增植株',
    'title' => '新增植株',
    'saveLabel' => '儲存新增植株',
    'openMethod' => 'openRecruit',
    'unavailableMessage' => '新增植株尚未備妥，請聯絡管理員。',
])

@if ($ready)
    <div class="workspace-action-row">
        <button type="button" class="recruit recruitbutton" aria-expanded="false" aria-controls="{{ $gridId }}-panel"
            data-tree-recruit-toggle="{{ $gridId }}"
            data-tree-recruit-open-method="{{ $openMethod }}"
            onclick="TreeEntryInput.toggleRecruit(@js($mainGridId), @js($gridId), this)">{{ $buttonLabel }}</button>
    </div>
    <section id="{{ $gridId }}-panel" wire:ignore.self style="display:none;"
        class="text_box workspace-content-panel workspace-grid-panel--table-width">
        <h2>{{ $title }}</h2><hr>
        @if ($slot->isNotEmpty())
            <x-data-entry.note>{{ $slot }}</x-data-entry.note>
        @endif
        <x-data-entry.handsontable :id="$gridId" :save-label="$saveLabel" />
    </section>
@else
    <p class="app-feedback-note app-feedback-note--info">{{ $unavailableMessage }}</p>
@endif
