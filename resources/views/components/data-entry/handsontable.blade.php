@props([
    'id',
    'saveLabel' => '儲存此 Plot',
    'showTopSave' => true,
    'showSave' => true,
    'recordCount' => null,
    'tableClass' => 'data-entry-hot',
    'feedbackClass' => '',
    'toolbarClass' => '',
])

<div class="data-entry-grid-wrap workspace-grid-section" data-entry-grid>
    @if ($recordCount !== null || isset($toolbar))
        <div @class(['workspace-grid-toolbar', $toolbarClass])>
            @if ($recordCount !== null)
                <span id="{{ $id }}-total">共有 {{ number_format($recordCount) }} 筆資料。</span>
            @endif
            {{ $toolbar ?? '' }}
        </div>
    @endif
    @if ($showSave && $showTopSave)
        <span id="{{ $id }}-feedback-top" data-entry-feedback="save" @class(['app-feedback-note', $feedbackClass])></span>
        <p class="data-entry-save-row workspace-grid-actions workspace-grid-actions--top">
            <button id="{{ $id }}-save-top" type="button" class="datasavebutton"
                data-data-entry-save="{{ $id }}">{{ $saveLabel }}</button>
        </p>
    @endif
    <div class="workspace-grid-viewport handsontable-content-shell">
        <div id="{{ $id }}" wire:ignore class="{{ $tableClass }}"></div>
    </div>
    @isset($bottomToolbar)
        <div @class(['workspace-grid-toolbar', $toolbarClass])>{{ $bottomToolbar }}</div>
    @endisset
    @if ($showSave)
    <span id="{{ $id }}-feedback" data-entry-feedback="save" @class(['app-feedback-note', $feedbackClass])></span>
    <p class="data-entry-save-row workspace-grid-actions workspace-grid-actions--bottom">
        <button id="{{ $id }}-save-bottom" type="button" class="datasavebutton"
            data-data-entry-save="{{ $id }}">{{ $saveLabel }}</button>
    </p>
    @endif
</div>
