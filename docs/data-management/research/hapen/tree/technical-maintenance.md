# 福山哈盆溪每木技術維護

> 文件維護日期：2026-12-08

## 輸入資料表與初始化

連線為 hapen_tree；工作表 record1、record2 分別保存第一次及第二次輸入。表結構使用 `2026_12_03_000001_create_hapen_tree_record_tables.php` 管理，migration 只建空表，不自動匯入名單。rollback 會移除兩張工作表，已有輸入結果時不可直接回滾。

「建立輸入名單」由 `TreeEntryPreparationService` 處理：僅第一次輸入的管理員可呼叫，後端再次確認工作項目權限。此方法不執行 migration 或任何 DDL，只填入兩張既有空表；若任一表不存在則提示先執行 migration，且不顯示建立名單按鈕。migration 不依賴已上傳來源，可先於部署階段完成。

準備名單前沿用 `TreeRecordPaperService::source()` 的來源檢查，若有排除資料則不建立名單。MySQL named lock 防止同時初始化；兩表的資料在同一 transaction 分批寫入，失敗時兩邊回滾，空表可於問題處理後重試。已有任一工作表資料時一律拒絕重建；單邊有資料的異常狀態交由管理員確認，不自行複製已輸入的一側。

| 欄位 | 定義／初始化 |
| --- | --- |
| id | 自動流水號，非植株識別 |
| source_id | fs2ha_survey1999.id，非植株識別，保留唯一索引；新增植株 NULL |
| stemid | 完整 tag.branch，文字唯一鍵；不移除括號或前導零 |
| tag、branch | 原主要表識別 |
| qx、qy、sqx、sqy | 樣區與小區；sqx/sqy 取 base.subqx/subqy |
| spcode、csp | 物種背景快照；UNKUNK 顯示 unknown |
| dbh99、previous_pom | 既有植株保留前次快照（POM=1.3），新增植株均 NULL |
| date、dbh | 本次日期與 DBH，初始化為 NULL |
| status、code、confirm | 本次 Status、Code、縮水確認，初始化空字串 |
| pom | 本次 POM，初始化 1.3 |
| note | 初始化複製前次 note，供本次沿用與編輯 |
| alternote | 特殊修改 JSON；獨立表格驗證後儲存，不直接套用至背景 |
| show | 可見列標記，初始化 1 |
| version | 整數版本，初始化 0，每次有變更才加 1 |
| created_by、created_at | 初始化操作者及時間 |
| updated_id、updated_at | 最近輸入操作者及時間 |

不另建合併背景表。工作表保留前次驗證快照，避免後續來源變動直接改變本次輸入基準；紀錄紙與歷史資料檢視仍查來源三表，不讀 record1／record2。

## 介面與共用程式

- `TreeShowentry`：輸入次數、權限、初始化入口、樣區／小區載入及儲存事件。輸入次數與目前範圍使用 Livewire Locked 屬性，後端仍逐次驗證範圍與權限。
- `TreeEntryService`：工作單位、研究欄位白名單、版本比對、背景核對及小區交易。
- `TreeRecruitService`：新增空列、優先物種選項、型態與範圍、重號、主分枝及整批新增交易；只寫當次工作表。
- `TreeCompare`：scope 保護的唯讀比對，使用研究 compareColumns，透過 TreeEntryComparator adapter 接入跨研究 EntryComparator；結果存 session、每頁 100 項，查詢失敗不顯示舊成功結果。
- `config/tree-entry.php` 的 hapen_tree：2×2 小區、欄位與 `mainStemStatusOnly`；不修改其他研究設定。
- `<x-data-entry.input-preparation>`：未建立名單時的共用初始化卡片；傳入 entry／tablesExist、第一次輸入網址、prepare-method=prepare 與 message／messageStatus，統一權限提示及 Livewire loading。研究仍負責 ready 判斷、管理員檢查與名單建立，不改已就緒的每木輸入版型。
- `<x-tree-entry.input>`：新版共用每木輸入頁，沿用 GEO-TREES 導覽概念，以通用頁首、卡片、note、上下儲存元件組合。
- `data-entry-grid.js`：新版公版表格掛載、session、錯誤定位、儲存狀態。新增通用事件，保留小苗實驗既有事件相容；未遷移 GEO-TREES 舊表格。
- `tree-entry-input.js`：每木 adapter，依研究設定鎖定欄位並交給 WorkUnitNavigator／UnsavedGuard 切換；不判斷研究名稱。

研究 pagination 設定每頁 30 筆，超過才顯示共用分頁導覽，使用 HandsontablePaginationDraft 保留整個小區名單，儲存／特殊修改前仍送出全部小區資料。切換小區從第 1 頁開始，儲存成功保留目前頁；未儲存時阻擋換頁。分頁 recordKey 設 stemid，錯誤依全小區列索引／stemid 跳轉及標示，不使用預設 id。資料列高度、備註字級及表格寬度使用 HandsontableEntryLayout。驗證失敗不重新掛載或覆蓋草稿；全部成功才套用後端最新資料與版本。

小區導覽以目前樣方固定 11、12、22、21 四格計算，不依有資料的小區產生，因此空小區亦可進入；首尾停止，不跨樣方或循環。特殊修改沿用 TreeEntryGrid 的共用獨立表格與便條紙圖示，主表經 DataEntryGrid 強制一般儲存，成功後由後端派送 tree-entry-special-open。JSON 只保存更正欄位，stemid／version 不寫入；儲存採 row lock 與版本檢查，成功遞增版本並回傳權威 rows，避免下一次主表儲存覆蓋更新。

## 特殊修改與刪除的公版比對

以下為 2026-12-08 的實作盤點。`TreeEntryGrid`／`TreeEntryInput` 是每木專用共用層，不代表已接上跨工作項目的特殊修改與刪除公版。此次僅更新文件與待辦，未修改哈盆溪介面或資料流程。

| 項目 | 哈盆溪每木現況 | 跨工作項目公版／遷移目標 |
| --- | --- | --- |
| 主表操作按鈕 | `tree-entry-input.js` 自建便條／X 圖示，使用 `tree-entry-special-button`；`tree-entry-grid.js` 另有特殊修改 renderer | 便條使用 `HandsontableSpecialModification.createButton()`，X 使用 `HandsontableEntryLayout.createDeleteButton()`；接入時盤點兩個 renderer 的實際入口，避免漏改或重複綁定 |
| 特殊修改外框 | `components/tree-entry/special-modification.blade.php` 的自訂 div 視窗，透過 display 開關 | 使用 `x-data-entry.special-modification variant="fields"` 的米白圓角外框、行內提示、右上關閉、靠右儲存，開關交由 `HandsontableSpecialModification` |
| 修改內容 | `TreeEntryGrid.openSpecialModification()` 建立一列 Handsontable，包含隱藏的 stemid／version | 改為共用樣式的欄位／值表單；研究 adapter 仍提供欄位與選項，stemid／version 作為識別與併發檢查參數，不混入修改內容 |
| 開啟前儲存 | `DataEntryGrid.save()` 強制先儲存主表，成功後由後端派送開啟事件；先檢查新增表草稿 | 保留現有順序與檢查；主表失敗不得開啟視窗 |
| 特殊修改未存與處理中狀態 | 特殊視窗未綁定 `HandsontableEntrySession`；關閉只隱藏視窗。送出時僅鎖定儲存按鈕，未完整鎖定編輯與關閉 | 補上獨立草稿 session；未存阻擋關閉、Esc 或切換。儲存期間鎖定編輯、送出與關閉；失敗保留內容，成功才清除 dirty |
| 新增植株刪除 | 已顯示 X 圖示，但自行建立按鈕與事件；尚未使用公版刪除工廠 | 只替換按鈕呈現與事件入口，保留既有未存保護、確認與 Livewire 呼叫 |
| 儲存與刪除後端 | `TreeEntryService::saveSpecialModification()`、`TreeRecruitService::delete()` | 保留研究服務與驗證，不因套版改成福山小苗 API 或移除交易／版本檢查 |

特殊修改只存更正欄位至 alternote JSON，不直接更動背景；目前後端不接受空修改內容，也不允許新增植株使用特殊修改。公版介面不得自行加入「刪除特殊修改」按鈕或把空白送出當作清除；是否支援清除須另訂研究規格。

新增植株刪除仍須由後端核對 scope、選定 recordN 與工作單位、status=-9、source_id=NULL、版本；主幹有分枝時拒絕，不連帶刪除。成功後只重載目前主表並校正頁碼，不影響另一輸入表或歷史資料。

共用規範見[特殊修改](../../../interface-specs/data-editing.md#25-特殊修改)及[表格資料列刪除按鈕](../../../interface-specs/handsontable.md#資料列刪除按鈕)，實作遷移列於 [README 待辦](README.md#待辦事項建立資料頁面時處理)。

## 儲存範圍

只允許 date、status、code、dbh、pom、note、confirm。背景、來源 id、前次數值、版本及管理欄位不得由瀏覽器決定。儲存只寫選定 record 表的當前小區，不修改歷史三表、raw 或另一份輸入表。

哈盆溪主幹 Status 影響分枝驗證，採小區整批交易；此為跨列相依例外，不套用至其他每木。錯誤訊息帶 row／field／code／message，通過後回傳完整權威 rows，供前端同步版本。特殊修改由 TreeEntryService::saveSpecialModification 獨立保存 alternote；尚未實作完成核准及點圖。

輸入注意事項為 pages/hapen/tree/entry-note，使用共用注意事項版型；比較頁套 data-entry.comparison，與 GEO-TREES、小苗共用結果元件及比對核心；每木配對／顯示設定在 config/data-comparison.php，研究 compareColumns 與排除仍由 adapter 處理。config/data-management.php 的 hapen.tree.download 為 disabled，透過既有 feature access 同時隱藏導覽及禁止直接進入；不影響紀錄紙端點。僅隱藏下載不需 migration，新增植株則須套用下述 nullable migration。

## 新增植株 schema 與介面契約

新增表的 sqx／sqy 預設空字串，逐列驗證 1、2，可同批跨小區（不可跨目前樣方）。資料仍寫同一張 recordN，以位置欄分屬各小區，主表自然牌號／branch 排序，並非為各小區另建實體表。

deleteRecruit(stemid, version) 每次重查 scope 與選定工作單位，交由 TreeRecruitService::delete 交易鎖定後核對位置、status=-9、source_id=NULL、版本；主幹有分枝時拒絕，不連帶刪除。成功只刪目前 recordN 的一列並重載主表，保留／校正目前分頁；不修改另一工作表、來源表或物種表。不需額外 migration。新增植株的特殊修改 endpoint 同樣拒絕，以免繞過前端 X 圖示。

`2026_12_04_000001_allow_new_plants_in_hapen_tree_records.php` 僅將兩工作表 source_id、dbh99、previous_pom 改為 nullable，既有值與 source_id 唯一索引保留。新增來源為 NULL，不造假來源或填 0。down 在任一工作表有 NULL 來源／快照時明確拒絕，不自動刪植株或補假值；必須另行確認回復策略。

本機已先備份所有資料庫至 db 容器 `/tmp/fdp-before-hapen-recruit-20261204-QFtsid.sql`，由預設連線套用 migration；record1、record2 各 11,985 筆的內容雜湊變更前後一致。中央 ledger 129 筆、Pending=0。主機仍由使用者部署並執行一般 migration，不需重傳歷史資料或重建輸入名單。

`<x-tree-entry.recruit>` 提供 toggle 與上下儲存表格，研究規則由 slot 傳入。openRecruit 經 scope、選定樣方與 nullable schema 檢查後派送 tree-entry-recruit-data，包含 containerId、mainGridId、columns、records、saveMethod=saveRecruitRows、saveGuardGridIds=[mainGridId]。前端只在收到 payload 後展開並掛載 DataEntryGrid。

DataEntryGrid 的 saveMethod 為可選 endpoint（預設 saveRows）；saveGuardGridIds 指定需先確認無 dirty／saving 的相關表格，儲存期間暫設相關表格唯讀，成功或失敗皆解鎖。新增結果以 data-entry-save-result 回傳，成功的 rows 是重設後預備空列，然後後端更新主表完整名單。TreeEntryInput 在切換工作單位前檢查關聯新增 session，收合亦先經 guard；重新整理／離站由共用 session beforeunload 保護。

新植株 status=-9 僅由後端設定。主表根據資料庫原 status 選 new mode，前次 comparison 傳空，不信任瀏覽器將舊株改成 -9。新增模式仍檢查日期、DBH ≥ 1、Code I／P／R、POM 與主分枝，status／confirm 不可由主表更改；前端 newRecordStatus 旗標只控制呈現，不是權限或驗證依據。

物種保留 csp；本地名稱只對應唯一 spcode 才填入，未列名錄或多碼名稱 spcode=NULL，使用者明確選 unknown 才填 UNKUNK。不將未列名錄種類加入正式物種表，日後名錄管理可由 source_id=NULL 且 spcode=NULL 的資料盤點。

TreeCompare 任一側為 -9 時，依 newCompareColumns 傳入公版的 additionalColumnsByStemid，額外檢查新增植株的位置、編號、分枝與物種；既有植株維持原欄位。唯讀比對不會修正新株名錄或位置。

## 驗證

- `HapenTreeRecruitTest`：nullable migration 保留快照、新增與未知物種、兩次獨立、批次主分枝、重號與原子驗證、主表混合儲存及 rollback 防護。
- `HapenTreeEntryPreparationTest`：來源檢查、雙表名單、快照與禁止覆寫。
- `HapenTreeEntryTest`：建立名單入口、缺表時不執行 DDL、管理員／工作項目權限、獨立輸入、Status 繼承、背景防竄改、DBH／POM／縮水及版本衝突。
- `HapenTreeEntryPagesTest`：次分頁路由與選取狀態。
- 2026-12-03 相關後端測試共 45 項通過；以隔離資料及模擬 Livewire 回應進行瀏覽器檢查，確認分枝 Status 的研究設定、上下儲存、dirty 切換防護、失敗保留草稿及成功後清除 dirty。完整工作項目頁另已於本機資料渲染確認，實際紙本輸入操作仍待使用者驗收。

部署仍依[研究資料庫規範](../../../operations/research-databases.md)稽核與備份，再執行 migration；本機驗證不代表主機已部署。

2026-12-03 本機已先備份，再執行指定 migration 並初始化：record1、record2 各 11,985 筆，日期及本次 DBH 尚未輸入；中央 ledger 為 128 筆、pending 0。備份位於本機 db 容器 `/tmp/fdp-before-hapen-entry-20261203-sD4POu.sql`，未部署至正式主機。

同日依使用者要求刪除兩份測試名單及資料表，確認沒有實際輸入；之後按確認的部署分工，使用原 migration 定義恢復本機兩張空表，中央 ledger 不變。兩表皆保留 0 筆，待使用者於第一次輸入按「建立輸入名單」測試，不自動重填。

上述為 12 月 3 日測試歷程；12 月 4 日新增功能開發前，使用者已重新建立兩份名單，各 11,985 筆。新增功能測試使用隔離資料，不向這兩張實際工作表新增測試植株。
