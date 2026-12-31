{{-- 檢查事項表「刪除資料」共用小視窗；每頁放一個，須置於可能隱藏的區塊之外。 --}}
<dialog id="seeds-review-delete-dialog" class="seeds-review-dialog">
    <form method="POST" class="seeds-review-dialog-panel" data-seeds-delete-form>
        @csrf @method('PATCH')
        <input type="hidden" name="deleted" value="1">
        <h6 class="app-dialog-title">刪除資料</h6>
        <hr>
        <p data-seeds-delete-label></p>
        <p>整筆資料將標記刪除，不匯入大表；同一筆的其他檢查事項一併結束。匯入大表前可復原。</p>
        <label for="seeds-review-delete-reason">刪除原因（必填）</label>
        <textarea id="seeds-review-delete-reason" name="reason" rows="3" maxlength="200" required></textarea>
        <label><input type="checkbox" name="input_error" value="1"> 輸入錯誤，紙本無需更正</label>
        <p class="seeds-review-dialog-actions">
            <button type="submit">刪除資料</button>
            <button type="button" onclick="this.closest('dialog').close()">取消</button>
        </p>
    </form>
</dialog>
<script>
(function () {
    const dialog = document.getElementById('seeds-review-delete-dialog');
    const form = dialog.querySelector('form');
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-seeds-delete-row]');
        if (!button) return;
        form.reset();
        form.action = button.dataset.action;
        dialog.querySelector('[data-seeds-delete-label]').textContent = button.dataset.label;
        dialog.showModal();
    });
})();
</script>
