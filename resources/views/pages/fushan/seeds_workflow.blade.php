@extends('layouts/seeds')

@section('workspace')
    <div class="workspace-content-body workspace-content-body--standard">
        <x-workspace-page-header title="種子雨資料輸入流程" />

        <div class="workspace-note">
            <ul class="workspace-notice-list">
                <li>種子雨採單次輸入。調查者完成一個 census 的基本資料檢查後即可送審並開始下一週；照片與掃描檔可在送審後補上，資料<strong>由管理員完成資料確認後才匯入正式大表</strong>；修改後的標籤照片與掃描檔可在匯入後補齊再結案。</li>
            </ul>
        </div>

        <div class="workspace-card-grid workspace-card-grid--spaced">
            <section class="text_box workspace-card-grid__item--full">
                <h2>調查者輸入與送審</h2>
                <hr>
                <ol>
                    <li><b>建立期次：</b>在「資料輸入」建立 census、調查日期及調查人員；可預先建立多週並先上傳調查資料掃描檔，但資料須依 census 順序輸入，前一期送審後才能輸入下一期。</li>
                    <li><b>輸入與儲存：</b>逐列輸入資料並按「儲存」。系統以 <code>checknote</code> 顯示基本欄位錯誤，未通過的資料須先修正。</li>
                    <li><b>完成整期檢查：</b>按「輸入完成，進行檢查」，系統重新檢查整期資料，並列出需要確認的檢查事項。
                        <ul>
                            <li>該物種過去未曾出現在本次記錄的 Trap。</li>
                            <li>Code 6 的物種在歷年相同月份沒有開花紀錄。</li>
                            <li>Code 1 或 Code 2 的物種在歷年相同月份沒有成熟果實或成熟種子紀錄。</li>
                            <li>種類以 <code>UNK</code> 開頭，或不在種子雨物種名單中。</li>
                            <li>Code 1、Code 2 且種子數 10 以上的資料，逐筆計算種子活性率（活性 ÷ 種子數），與該物種歷史活性率（歷年總活性 ÷ 總種子數）相差超過 15 個百分點；種子數未達 10 或種子數／活性不是數值時不檢查。</li>
                        </ul>
                    </li>
                    <li><b>照片要求：</b><code>UNK</code> 或不在種類名單的資料必須補樣本照片；其他檢查事項先提示管理員，再由管理員決定是否要求照片。</li>
                    <li><b>完成並送審：</b>基本資料檢查通過即可送審。送審資料會鎖定，調查者不可再直接修改資料列。</li>
                    <li><b>補附件：</b>要求補的樣本照片須在匯入大表前補齊，或由管理員確認免補；修改後的標籤照片與該 census 的完整調查紙本掃描檔須在管理員結案前完成。</li>
                    <li><b>開始下一週：</b>送審完成後即可回到「資料輸入」輸入下一個 census（尚未建立時先建立日期），不需等待前一期結案。</li>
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
                    <li>核對輸入資料、檢查事項照片及紙本掃描檔；需要時可直接修改、新增或標記刪除資料；刪除須填寫原因。單筆修改與刪除也可直接在「管理員審核」操作。</li>
                    <li>如需佐證，按「補樣本照片」；調查者補件後再確認。照片顯示資料有誤時，至完整資料檢查修改後再確認。</li>
                    <li>管理員修改資料後，系統將該 census 標為需重新上傳掃描檔；修改種類或 Code 另自動要求補標籤照片。</li>
                    <li><b>資料確認：</b>管理員審核的檢查事項均確認後，按「資料確認完成，匯入大表」。系統寫入 <code>fulldata</code>，該期改為「已匯入，待結案」，<code>record1</code> 保留為唯讀。</li>
                    <li><b>修改後確認：</b>確認新版掃描檔與標籤照片（不合格時按「補標籤照片」），完成後按「修改後確認完成，結案」，系統只清除該 census 的 <code>record1</code>。</li>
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
                            <tr><td>資料審核</td><td>管理員</td><td>由「完整資料檢查」修改完整工作表，並於「管理員審核」確認項目、要求補件、匯入大表及結案。</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
