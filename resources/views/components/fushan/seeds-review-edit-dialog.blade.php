@props(['species' => []])
{{-- 管理員審核表「修改資料」小視窗：檢查未通過時保留視窗與輸入內容，成功後重新載入。 --}}
<dialog id="seeds-review-edit-dialog" class="seeds-review-dialog seeds-review-edit-dialog">
    <form class="seeds-review-dialog-panel" autocomplete="off">
        <h6 class="app-dialog-title">修改資料</h6>
        <hr>
        {{-- 欄序、欄寬與配色比照資料輸入表格。 --}}
        <div class="seeds-review-edit-scroll">
            <table class="seeds-review-edit-row">
                <colgroup>@foreach([62, 130, 58, 70, 70, 70, 70, 64, 100, 180] as $width)<col style="width: {{ $width }}px">@endforeach</colgroup>
                <thead><tr>@foreach(['Trap', '種類', 'Code', '數量', '種子數', '活性', '碎片', '性別', '鑑定者', '備註'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                <tbody><tr>
                    <td><input name="trap" aria-label="Trap" inputmode="numeric" required></td>
                    <td><input name="csp" aria-label="種類" list="seeds-review-edit-species" required></td>
                    <td><select name="code" aria-label="Code" required>@foreach(range(1, 6) as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach</select></td>
                    <td><input name="count" aria-label="數量" class="seeds-review-edit-number" required></td>
                    <td><input name="seeds" aria-label="種子數" class="seeds-review-edit-number"></td>
                    <td><input name="viability" aria-label="活性" class="seeds-review-edit-number"></td>
                    <td><input name="fragments" aria-label="碎片" class="seeds-review-edit-number"></td>
                    <td><select name="sex" aria-label="性別">@foreach(['', 'F', 'M', 'MF'] as $sex)<option value="{{ $sex }}">{{ $sex }}</option>@endforeach</select></td>
                    <td><input name="identifier" aria-label="鑑定者"></td>
                    <td><input name="note" aria-label="備註"></td>
                </tr></tbody>
            </table>
        </div>
        <datalist id="seeds-review-edit-species">@foreach($species as $csp)<option value="{{ $csp }}"></option>@endforeach</datalist>
        <label><input type="checkbox" name="input_error" value="1"> 輸入錯誤，紙本無需更正</label>
        <p class="workspace-text--danger" data-seeds-edit-error hidden></p>
        <p class="seeds-review-dialog-actions">
            <button type="submit">儲存</button>
            <button type="button" onclick="this.closest('dialog').close()">取消</button>
        </p>
    </form>
</dialog>
<script>
(function () {
    const dialog = document.getElementById('seeds-review-edit-dialog');
    const form = dialog.querySelector('form');
    const error = dialog.querySelector('[data-seeds-edit-error]');
    const submit = form.querySelector('[type="submit"]');
    let action = '';
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-seeds-edit-row]');
        if (!button) return;
        form.reset();
        error.hidden = true;
        action = button.dataset.action;
        Object.entries(JSON.parse(button.dataset.record)).forEach(([name, value]) => {
            form.elements[name].value = value ?? '';
        });
        dialog.showModal();
    });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        submit.disabled = true;
        error.hidden = true;
        try {
            const response = await fetch(action, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @js(csrf_token()),
                },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(Object.values(payload.errors || {}).flat().join(' ') || payload.message || '儲存失敗，請重新整理頁面後再試。');
            }
            sessionStorage.setItem('seeds-review-items-scroll:' + window.location.pathname, String(window.scrollY));
            window.location.reload();
        } catch (exception) {
            error.textContent = exception.message;
            error.hidden = false;
            submit.disabled = false;
        }
    });
})();
</script>
