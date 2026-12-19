@extends('layouts/seeds')

@section('workspace')
    <div class="workspace-content-body workspace-content-body--standard">
        <x-workspace-page-header title="種子雨資料輸入流程" />

        <div class="workspace-note">
            <ul class="workspace-notice-list">
                <li>種子雨採單次輸入。調查者完成一個 census 的基本資料檢查後即可送審並開始下一週；照片與掃描檔可在送審後補上，資料<strong>由管理員審核結案後才匯入正式大表</strong>。</li>
            </ul>
        </div>

        <div class="workspace-card-grid workspace-card-grid--spaced">
            <section class="text_box workspace-card-grid__item--full">
                <h2>調查者輸入與送審</h2>
                <hr>
                <ol>
                    <li><b>建立期次：</b>在「資料輸入」建立本週 census、調查日期及調查人員；同一時間只能有一個輸入中的 census。</li>
                    <li><b>輸入與儲存：</b>逐列輸入資料並按「儲存」。系統以 <code>checknote</code> 顯示基本欄位錯誤，未通過的資料須先修正。</li>
                    <li><b>完成整期檢查：</b>按「輸入完成，進行檢查」，系統重新檢查整期資料，並列出需要人工確認的項目。
                        <ul>
                            <li>該物種過去未曾出現在本次記錄的 Trap。</li>
                            <li>Code 6 的物種在歷年相同月份沒有開花紀錄。</li>
                            <li>Code 1 或 Code 2 的物種在歷年相同月份沒有成熟果實或成熟種子紀錄。</li>
                            <li>種類以 <code>UNK</code> 開頭，或不在種子雨物種名單中。</li>
                            <li>同一物種 Code 1、Code 2 的本週種子活性率，與該物種歷史各週活性率平均相差超過 10 個百分點；種子數為 0 或種子數／活性不是數值時不納入比率計算。</li>
                        </ul>
                    </li>
                    <li><b>照片要求：</b><code>UNK</code> 或不在種類名單的資料必須補樣本照片；其他人工檢查先提示管理員，再由管理員決定是否要求照片。</li>
                    <li><b>完成並送審：</b>基本資料檢查通過即可送審。送審資料會鎖定，調查者不可再直接修改資料列。</li>
                    <li><b>補附件：</b>必要照片與該 census 的完整調查紙本掃描檔可在送審後補上，但須在管理員結案前完成。</li>
                    <li><b>開始下一週：</b>送審完成後即可回到「資料輸入」建立下一個 census，不需等待前一期結案。</li>
                </ol>
            </section>

            <section class="text_box">
                <h2>送審後的補件</h2>
                <hr>
                <ul>
                    <li>調查者可在「送審資料」查看所有尚未結案的 census，並由列表開啟「完整資料」或「審核結果與補件」。</li>
                    <li>進入「資料輸入」時，頁面會提醒仍有必要照片待補的 census。</li>
                    <li>需要補照片時，依原有檢查原因重新上傳指定的物種確認照片或樣本標籤照片，再按「完成補件」。</li>
                    <li>管理員修改資料後，調查者可由「送審資料」開啟完整資料查看淺藍色資料列，或在補件頁檢視修改明細，依修改結果更新紙本。</li>
                    <li>紙本更新後，到「調查資料掃描檔」重新上傳該 census 的完整掃描檔。</li>
                </ul>
            </section>

            <section class="text_box">
                <h2>管理員審核與結案</h2>
                <hr>
                <ol>
                    <li>在「資料審核」開啟指定 census 的完整 <code>record1</code> 表格。</li>
                    <li>核對輸入資料、人工檢查照片及紙本掃描檔；需要時可直接修改、新增或標記刪除資料。</li>
                    <li>如需調查者補件，建立補件要求並指定物種照片或標籤照片。</li>
                    <li>管理員修改資料後，系統將該 census 標為需重新上傳掃描檔；新版掃描檔須由管理員確認。</li>
                    <li>所有人工檢查事項與掃描檔均確認後，管理員按「確認結案並匯入正式資料」。</li>
                    <li>系統將該 census 寫入 <code>fulldata</code>，並只清除該 census 的 <code>record1</code>。</li>
                </ol>
            </section>

            <section class="text_box workspace-card-grid__item--full">
                <h2>各頁面用途</h2>
                <hr>
                <div class="data-table-wrap">
                    <table class="tablesorter seeds-workflow-table">
                        <thead>
                            <tr>
                                <th>頁面</th>
                                <th>使用者</th>
                                <th>用途</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>資料輸入</td><td>調查者</td><td>建立期次、逐列輸入、儲存及啟動整期檢查。</td></tr>
                            <tr><td>送審資料</td><td>調查者、管理員</td><td>查看尚未結案批次、完整送審資料、照片與補件。</td></tr>
                            <tr><td>調查資料掃描檔</td><td>調查者、管理員</td><td>搜尋、上傳、取代及確認 census 掃描檔。</td></tr>
                            <tr><td>資料審核</td><td>管理員</td><td>由「完整資料審核」修改完整工作表，並於「人工檢查審核」確認項目、要求補件及結案。</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
