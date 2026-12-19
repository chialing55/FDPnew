@extends('layouts.hapen-tree')

@section('workspace')
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="資料上傳處理說明">
        <p>說明哈盆溪每木歷史 CSV 寫入哪些資料表，以及上傳時整理的內容。</p>
        <p><a href="{{ route('admin.hapen.tree.upload') }}">返回資料上傳</a></p>
    </x-workspace-page-header>

    <div class="workspace-note">
        <ul class="workspace-notice-list">
            <li>植株背景與 1999 調查保留原始資料，整理後寫入主要表；物種清單直接寫入主要表。</li>
            <li>各資料集獨立上傳，<strong>已有資料時不允許覆寫</strong>；驗證或寫入失敗不保留本次匯入資料。</li>
        </ul>
    </div>

    <div class="workspace-card-grid workspace-card-grid--spaced">
    <section class="text_box workspace-card-grid__item--full">
        <h2>共同處理流程</h2>
        <hr>
        <ol>
            <li>讀取 UTF-8 CSV（可含 BOM，單檔上限 10 MB），檢查表頭名稱與順序、欄數、必要值、數字格式與文字長度；空白列略過。</li>
            <li>植株背景與 1999 調查另存原始資料於 _raw 表，保留 NA、空字串、前後空白與數字表示法，並記錄原檔名 source_file、來源列號 source_row（表頭為第 1 列）。保存的是解析後欄位值，不是原始 CSV 檔案。</li>
            <li>主要資料去除欄位前後空白，空字串及完整值 NA 轉為 NULL，再依下列各表規則整理。tag、stemid 保留文字、前導零、尾碼與括號；NA.0 不視為空值。</li>
            <li>全檔驗證通過才寫入。同一資料集的原始表與主要表在同一交易中寫入，任一寫入失敗全部回滾；驗證失敗不保存原始資料。</li>
        </ol>
        <p>各資料集獨立上傳；主要表或對應原始表已有資料時，拒絕再次匯入，不覆寫既有資料。CSV 不需提供 id，資料庫流水號不代表歷史植株識別碼。</p>
    </section>

    <section class="text_box">
        <h2>植株背景：fs2ha_base_raw → fs2ha_base</h2>
        <hr>
        <p>CSV 欄位：tag, spcode, qx, qy, subquad, quadx, quady, plotx, ploty。</p>
        <ul>
            <li>原始表保留上述九個來源欄位；主要表供植株牌號、物種及位置查詢使用。</li>
            <li>依 subquad 衍生 subqx、subqy：A → (2,2)、B → (2,1)、C → (1,1)、D → (1,2)；空值則兩欄留空，其他代碼拒絕匯入。CSV 不需新增這兩欄。</li>
            <li>qx、qy 必須為 0–65535 整數；quadx、quady、plotx、ploty 可空，有值時須為有效數值。</li>
            <li>套用下列已確認牌號修正後，缺少的 spcode 補為 UNKUNK，表示未知物種；不推定實際物種。</li>
        </ul>
    </section>

    <section class="text_box">
        <h2>物種清單：fs2ha_splist</h2>
        <hr>
        <p>CSV 欄位：spcode, common_name_c, taxon_id, name_id, simple_name, family, genus, epithet, subsp_var, family_c, genus_c。</p>
        <p>整理前後空白與 NA／空字串後，直接寫入物種清單，不另建 _raw 表。spcode 必填；保留上傳的物種名稱與分類資訊，不自動連結共用植物名錄，也不自動訂正分類。</p>
    </section>

    <section class="text_box">
        <h2>1999 調查：fs2ha_survey1999_raw → fs2ha_survey1999</h2>
        <hr>
        <p>CSV 欄位：tag, stemid, branch, dbh, H, note（H 須大寫）。</p>
        <ul>
            <li>原始表保留來源值；主要表保存每筆枝幹的歷史測量及備註，不合併分枝。</li>
            <li>stemid、branch、dbh 必填；branch 為 0–65535 整數，H 可空，有值時亦為 0–65535 整數；dbh 須為有效數值。</li>
            <li>套用下列已確認的 tag／stemid 修正；NA2 的 note 追加「不確定在哪個小區」，保留既有備註且不重複追加。其餘測量值不自動更改。</li>
        </ul>
    </section>

    <section class="text_box workspace-card-grid__item--full">
        <h2>已確認的人工修正（僅作用於主要表）</h2>
        <hr>
        <div class="data-table-wrap">
            <table class="tablesorter">
                <thead>
                    <tr>
                        <th scope="col">修正項目</th>
                        <th scope="col">base 來源條件</th>
                        <th scope="col">survey1999 來源條件</th>
                        <th scope="col">主要表修正結果</th>
                        <th scope="col">注意事項</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">NA1</th>
                        <td>tag 缺值、spcode=BLASCO、qx=0、qy=8、subquad=B</td>
                        <td>tag 缺值、stemid=NA.0、branch=0、dbh=2.2</td>
                        <td>兩表 tag=NA1；調查 stemid=NA1.0。</td>
                        <td>其餘欄位依一般整理規則處理。</td>
                    </tr>
                    <tr>
                        <th scope="row">NA2</th>
                        <td>tag 與 spcode 缺值、qx=0、qy=1、subquad 缺值</td>
                        <td>tag 缺值、stemid=NA.0、branch=0、dbh=13.6</td>
                        <td>
                            <ul>
                                <li>兩表 tag=NA2；調查 stemid=NA2.0。</li>
                                <li>base 物種補為 UNKUNK，小區設 A、subqx/subqy=2/2。</li>
                                <li>調查 note 追加「不確定在哪個小區」，保留既有備註且不重複追加。</li>
                            </ul>
                        </td>
                        <td>實際小區仍不確定。來源已標記 NA2 時亦套用小區與備註補正；物種僅在缺值時補為 UNKUNK。</td>
                    </tr>
                    <tr>
                        <th scope="row">NA3</th>
                        <td>tag 缺值、spcode=ENGERO、qx=5、qy=18、subquad=B</td>
                        <td>tag 缺值、stemid=NA.0、branch=0、dbh=4.0</td>
                        <td>兩表 tag=NA3；調查 stemid=NA3.0。</td>
                        <td>不推定缺少的精確位置。</td>
                    </tr>
                    <tr>
                        <th scope="row">10963 重號</th>
                        <td>tag=10963、spcode=PYRESH、qx=8、qy=0、subquad=B</td>
                        <td>tag=10963、stemid=10963.0、branch=0、dbh=12</td>
                        <td>兩表 tag=10963(10964)；調查 stemid=10963(10964).0。</td>
                        <td>僅修正符合條件的列；RANDCO、dbh=3.5 那株保留原牌號，括號完整保存。</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p>上述修正不改動 _raw。已補好牌號的來源不重新改號；其他缺牌號或不同測量值不自動套用此配對。</p>
    </section>

    <section class="text_box workspace-card-grid__item--full">
        <h2>後續使用與重新上傳</h2>
        <hr>
        <p>紀錄紙與資料檢視使用主要表：以 tag 對應植株背景、以 spcode 對應物種。上傳保留來源重複識別碼與缺牌號資料，不強制建立唯一識別碼或跨表關聯；成功匯入不代表每筆都能正確配對，紀錄紙仍會檢查並排除不可靠配對。</p>
        <p>record1、record2 為本次調查的雙次輸入工作表，由第一次輸入頁另行建立名單；上傳歷史資料不會建立或更新這兩表。特殊修改保存在工作表 alternote，不直接改動上傳來源。</p>
        <p>若需重傳，須先備份並確認原始表與主要表的清理方式，不能直接覆寫或只清主要表，也不能以處理後資料重建原始表。既有輸入名單不隨重傳更新，是否重建須另行確認。</p>
    </section>
    </div>
</div>
@endsection
