<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="福山哈盆溪每木資料輸入注意事項" />
    <div class="workspace-note">
        <ul class="workspace-notice-list">
            <li>兩次輸入須各自依紙本獨立完成，不參考或複製另一次結果。</li>
            <li>輸入後須按「儲存」；點特殊修改圖示也會先自動儲存主表，成功才開啟修改表格。</li>
            <li>日期空白視為未輸入；有日期的列須一起通過本小區檢查，失敗時整個小區不寫入。</li>
        </ul>
    </div>
    <div class="workspace-card-grid workspace-card-grid--spaced">
        <section class="text_box workspace-card-grid__item--full">
            <h2>選擇樣方與開始輸入</h2><hr>
            <ol>
                <li>先選 <b>qx、qy</b> 的 10×10 樣方，再按「送出」。未選樣方時會提示尚未輸入的建議起點。</li>
                <li>使用右側 2×2 小區方格，或依 <b>(1,1) → (1,2) → (2,2) → (2,1)</b> 前後切換。小區不循環、不跨樣方、不跳過空小區；空小區可直接往下一區。</li>
                <li>跨樣方請用「上一個樣方／下一個樣方」。有未儲存異動時須先儲存才能切換。</li>
                <li>可使用 <b>Tab、Enter、方向鍵</b> 移動儲存格。每頁最多 30 筆，超過 30 筆的小區會分頁；上下皆可儲存，換頁前須先儲存。</li>
            </ol>
        </section>
        <section class="text_box">
            <h2>日期與背景欄位</h2><hr>
            <ul>
                <li><b>Date</b> 填實際調查日期，格式 <b>YYYY-MM-DD</b>；不是今天的輸入日期。空白或 0000-00-00 視為未輸入，儲存時略過。</li>
                <li><b>10x、10y、5x、5y、tag、b、csp、dbh99</b> 為唯讀背景，不能直接在主表修改。</li>
                <li><b>b=0</b> 為主幹，其他為分枝；dbh99 是 1999 年測量值，供核對本次 DBH。</li>
                <li><b>note</b> 初始帶入前次備註，依紙本保留或補充。以中文句號「。」區分新舊內容，英文與數字用半形。</li>
            </ul>
        </section>
        <section class="text_box">
            <h2>Status 與 Code</h2><hr>
            <ul>
                <li><b>Status</b> 可空白或填 <b>0、-1、-2、-3</b>，一格只能一個值，依紙本填寫。僅主幹可填，分枝為唯讀並依主幹狀態驗證。</li>
                <li>Status 有值時，該株已輸入各枝幹的 <b>DBH 須為 0、Code 留白</b>；Status 空白時，DBH 須至少 1。</li>
                <li><b>Code</b> 可空白或使用 <b>C、I、P、R</b>：C 為本次變更 POM，I 為不正常 POM，P 為倒伏，R 為無性拓殖分株。</li>
                <li>多碼依字母排序，不重複、不留空格；系統統一轉大寫。<b>R 僅能用於分枝</b>。</li>
                <li>狀態只保存調查內容，不會在一般儲存時自動刪除植株或重建後續名單。</li>
            </ul>
        </section>
        <section class="text_box">
            <h2>DBH、POM 與縮水</h2><hr>
            <ul>
                <li><b>DBH</b> 填本次實測值，須為數值；一般存活枝幹須 ≥ 1。不使用樹蕨高度，也不套用 GEO-TREES 的 M、-- 鎖定規則。</li>
                <li>本次 DBH 小於 <b>dbh99</b>，須勾「縮水」，或依 POM 改變規則填 C。未縮小時不可勾縮水，填 C 也不可同時勾。</li>
                <li><b>POM</b> 預設 1.3。本次變更時須有 C、數值須與前次不同，並在 note 說明。</li>
                <li>前次 POM 原本記錯，不是本次改變時，請使用特殊修改的「原POM」，不要用 C 取代更正。</li>
            </ul>
        </section>
        <section class="text_box">
            <h2>特殊修改 <i class="fa-regular fa-note-sticky" aria-hidden="true"></i></h2><hr>
            <ol>
                <li>點表格最後的便條紙圖示；系統先自動儲存主表，檢查成功才開啟修改表格，毋須先另外按儲存。</li>
                <li>只填需要更正的 <b>10x、10y、5x、5y、tag、b、csp、原POM、其他</b>。位置限制 qx=0–9、qy=0–19、小區=1–2；物種請從選單選擇。</li>
                <li>分枝改為獨立個體時，依紙本填新 tag，並明確填 <b>b=0</b>；重複的 tag／b 組合會被拒絕。</li>
                <li>按「儲存特殊修改」才保存；空白不寫入，0 會保留。再次開啟可見已存內容。</li>
                <li>更正內容暫存於該次輸入紀錄，不直接更動背景或歷史來源。沒有原始依據時請先向管理員確認。</li>
            </ol>
        </section>
        <section class="text_box workspace-card-grid__item--full">
            <h2>儲存、修正與資料比對</h2><hr>
            <ol>
                <li>可先輸入部分資料再儲存；沒有日期的列略過。已填日期的主幹與分枝一起驗證，任一錯誤時本小區全部不寫入。</li>
                <li>儲存失敗會保留畫面內容並標示錯誤格，修正後再次儲存。版本過期時請另開頁面核對，不要直接重新整理而遺失草稿。</li>
                <li>特殊修改失敗也會保留視窗內容，修正後重試；成功才關閉視窗。</li>
                <li>完成兩次獨立輸入後，到 <a href="{{ route('admin.hapen.tree.compare') }}">資料比對</a> 檢查缺漏、調查欄位與特殊修改差異，回對應輸入頁修正後重新比對。</li>
                <li>目前沒有「輸入完成」或自動核准／匯入功能；相符後仍須由管理員安排後續處理。植株點圖尚未開放。</li>
            </ol>
        </section>
        <section class="text_box workspace-card-grid__item--full">
            <h2>新增植株</h2><hr>
            <ol>
                <li>先儲存主表，再按下方「新增植株」展開表格；不用時可收合。有未儲存新增內容時不可收合或切換樣區，離站會提示。</li>
                <li>只做新增，不記漏記。樣方固定為目前 qx、qy；小區編號不預填，sqx、sqy 限 1、2，可同批輸入多個小區。填寫 tag、b、物種、日期、DBH、POM，以及必要的 Code／Note。tag 必填但不限編碼格式，b 預設 0，POM 預設 1.3。儲存後歸入各小區並依牌號、分枝排序。</li>
                <li>新增 DBH 須 ≥ 1，Code 只可 I、P、R，不可 C；R 只能用於分枝。分枝須有同小區主幹，可把主幹與分枝放在同一批儲存。</li>
                <li>物種選單優先列樣區已使用的種類，也可直接填寫未列名錄的新名稱；系統保留原名稱，等待日後名錄管理確認，不會自動改成 unknown。</li>
                <li>表格預備 10 列，未填寫的預設空列略過，已開始填的列必須完整通過檢查；本批次全部通過才寫入，成功後清空，失敗保留內容。</li>
                <li>系統自動保存 <b>Status=-9</b> 作新增標記，不能手動修改。沒有前次資料，所以不檢查前次 DBH／POM，也不能勾縮水；其他驗證照常。</li>
                <li>已存新植株的縮水格為灰底空白，不提供特殊修改，改用 X 刪除。先儲存兩表修改，再確認刪除；主幹有分枝時須先刪分枝。只刪目前這次輸入的新植株，不影響另一份或歷史資料。</li>
            </ol>
        </section>
    </div>
</div>
