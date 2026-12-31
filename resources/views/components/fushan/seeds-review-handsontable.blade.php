@props([
    'id' => 'seeds-review-grid',
    'rows',
    'reviewItems' => collect(),
    'species' => [],
    'saveUrl',
])

<x-data-entry.handsontable
    :id="$id"
    save-label="儲存完整表格"
    :record-count="$rows->count()"
    table-class="data-entry-hot seeds-review-hot"
>
    <x-slot:toolbar>
        <x-data-entry.pagination-navigation :id="$id" />
    </x-slot:toolbar>
    <x-slot:bottomToolbar>
        <x-data-entry.pagination-navigation :id="$id" suffix="-bottom" />
    </x-slot:bottomToolbar>
</x-data-entry.handsontable>

<dialog id="{{ $id }}-new-review-dialog" class="seeds-review-dialog">
    <form method="dialog" class="seeds-review-dialog-panel">
        <h6 class="app-dialog-title">新增審核</h6>
        <hr>
        <p id="{{ $id }}-new-review-row"></p>
        <label><input id="{{ $id }}-request-sample" type="checkbox"> 要求補樣本照片</label>
        <label><input id="{{ $id }}-mark-delete" type="checkbox"> 標記刪除此筆資料</label>
        <div id="{{ $id }}-delete-fields" class="seeds-review-delete-fields" hidden>
            <label for="{{ $id }}-delete-reason">刪除原因（必填）</label>
            <textarea id="{{ $id }}-delete-reason" rows="3" maxlength="200"></textarea>
            <label><input id="{{ $id }}-delete-input-error" type="checkbox"> 輸入錯誤，紙本無需更正</label>
        </div>
        <p id="{{ $id }}-new-review-error" class="workspace-text--danger" hidden></p>
        <p class="seeds-review-dialog-actions">
            <button id="{{ $id }}-apply-review" type="button">新增</button>
            <button type="button" onclick="this.closest('dialog').close()">取消</button>
        </p>
    </form>
</dialog>

<script>
window.addEventListener('load', function () {
    window.SeedsReviewGrid.mount(@js($id), {
        rows: @js($rows->map(function ($row) use ($reviewItems) {
            $row->review_count = $reviewItems->where('row_uuid', $row->row_uuid)->count();
            return $row;
        })),
        species: @js($species),
        saveUrl: @js($saveUrl),
        reviewUrlTemplate: @js(url('/admin/fushan/seeds/reviews/'.($rows->first()->census ?? 0).'/rows/__ROW_ID__/review')),
        csrf: @js(csrf_token()),
    });
}, { once: true });
</script>
