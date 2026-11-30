@props([
    'id',
    'saveEnabled' => false,
    'saveLabel' => '儲存',
])

<div class="tree-entry-data-table workspace-grid-section" style="margin-top:20px; max-width:100%;">
    <div class="pages workspace-grid-toolbar" style="margin-bottom:14px; gap:12px;">
        <div id="{{ $id }}-total" class="totalnum"></div>
        <div id="{{ $id }}-page" class="pagenote" style="display:none;"></div>
        <label style="display:inline-flex; align-items:center; gap:6px;">
            <span>每頁</span>
            <select id="{{ $id }}-size">
                <option value="20">20</option>
                <option value="40">40</option>
            </select>
            <span>筆</span>
        </label>
        <a id="{{ $id }}-previous" class="prev" style="display:none;">上一頁</a>
        <a id="{{ $id }}-next" class="next" style="display:none;">下一頁</a>
    </div>

    <span id="{{ $id }}-feedback-top" class="datasavenote savenote app-feedback-note"></span>
    <div class="workspace-grid-viewport handsontable-content-shell">
        <div id="{{ $id }}" wire:ignore class="fs100"></div>
    </div>
    <span id="{{ $id }}-feedback" class="datasavenote savenote app-feedback-note"></span>
    <p class="workspace-grid-actions" style="margin-top:15px;">
        <button id="{{ $id }}-save" type="button" class="datasavebutton" @disabled(!$saveEnabled)>{{ $saveLabel }}</button>
    </p>
</div>
