<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="資料上傳">
        <p>歷史資料（2022–2026）一次性匯入；2027 年起以資料輸入登打，不再上傳檔案。</p>
        <p>請一次選取 10 個原始 CSV：Lan_2022.csv～Lan_2026.csv、NanI_2022.csv～NanI_2026.csv（UTF-8 或 Big5，單檔上限 20 MB）。</p>
    </x-workspace-page-header>

    <section class="workspace-note workspace-upload-flow" aria-labelledby="upload-flow-title">
        <h6 id="upload-flow-title">上傳處理流程</h6>
        <ol>
            <li>檢查檔名、表頭與資料列；有誤時整批不寫入。</li>
            <li>每個原始檔整張取代對應的 raw 資料表，逐列保存原值。</li>
            <li>先套用個案修正，再執行清理規則，重建 cleaned 與修改紀錄。</li>
            <li>由 cleaned 重建植株、分枝與年度記錄，並建立研究物種連結。</li>
        </ol>
        <p>正式資料已有修改紀錄或 2027 年起的記錄時，不能再上傳重建。</p>
    </section>

    @if (session('status'))
        <div class="app-feedback-note app-feedback-note--success app-feedback-note--spaced">
            {{ session('status') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="app-feedback-note app-feedback-note--error app-feedback-note--spaced">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="workspace-upload-grid">
        <form class="text_box" method="POST" action="{{ route('admin.nanjenshan.mortality.upload.store') }}"
            enctype="multipart/form-data" data-form-loading>
            @csrf
            <h2>歷史原始資料</h2>
            <hr>
            <input type="file" name="files[]" accept=".csv" multiple required>
            <button type="submit">上傳、整理並匯入正式資料</button>
            <x-form-loading>資料上傳與處理中，請稍候，勿關閉或重新整理頁面。</x-form-loading>
        </form>

        <section class="text_box">
            <h2>目前資料筆數</h2>
            <hr>
            @include('pages.nanjenshan.mortality.partials.count-table')
            <p><a href="{{ route('admin.nanjenshan.mortality.cleaning') }}">查看清理規則與刪除、補上的資料列</a></p>
        </section>
    </div>
</div>
