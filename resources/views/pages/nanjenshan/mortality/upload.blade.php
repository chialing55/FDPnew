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
            enctype="multipart/form-data">
            @csrf
            <h2>歷史原始資料</h2>
            <hr>
            <input type="file" name="files[]" accept=".csv" multiple required>
            <button type="submit" onclick="this.disabled=true; this.form.submit();">上傳、整理並匯入正式資料</button>
        </form>

        <section class="text_box">
            <h2>目前資料筆數</h2>
            <hr>
            <table class="tablesorter">
                <thead>
                    <tr><th>年度</th><th>Lan</th><th>NanI</th></tr>
                </thead>
                <tbody>
                    @foreach ([2022, 2023, 2024, 2025, 2026] as $year)
                        <tr>
                            <td>{{ $year }}</td>
                            <td>{{ number_format($counts['raw']["Lan_{$year}"]) }}</td>
                            <td>{{ number_format($counts['raw']["NanI_{$year}"]) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p>
                修改後資料 {{ number_format($counts['cleaned']) }} 筆（修改紀錄 {{ number_format($counts['changes']) }} 筆）；
                正式資料植株 {{ number_format($counts['trees']) }} 株、分枝 {{ number_format($counts['stems']) }} 個、年度記錄
                {{ number_format($counts['records']) }} 筆。
            </p>
        </section>
    </div>
</div>
