# 福山小苗程式維護對照

> 文件維護日期：2026-12-17

本文件集中記錄福山小苗 route、Controller、Livewire、JavaScript、資料表及共用元件。使用者操作與資料判讀以各頁籤文件為準。

## 共用頁面架構

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| Route | `routes/web_admin_legacy.php` 的 `admin/fushan/seedling` 群組 | 套用 `scope:fushan,seedling`；修改與匯入另加 `admin`，下載沿用工作項目 scope |
| Layout | `resources/views/layouts/seedling.blade.php` | 導覽與樣式；輸入頁載入 `seedling/entry.js`，其餘頁面保留舊腳本 |
| Controller | `app/Http/Controllers/Fushan/SeedlingController.php` | 頁面入口、工作表準備、下載與研究成果 |
| 導覽元件 | `resources/views/components/workspace-navigation.blade.php` | 第一層及資料輸入、資料處理第二層導覽 |

## 輸入注意事項維護

- 頁面：`resources/views/pages/fushan/seedling_note.blade.php`；規格：[資料輸入的輸入注意事項](data-entry.md#輸入注意事項)，代碼定義見 data-spec.md。
- 依種子雨資料輸入文件的完整程度，記錄共同操作、環境與撿到環、小苗量測、Status／Recruit、新增苗與主幹查找、Note／特殊修改及錯誤修正，不再僅保留簡易摘要。
- 頁面依公版 standard、workspace-note 與卡片 grid；Status 為個體存活狀態 A／G／D／N，Recruit 記來源身分 R／O／T／S／N，不得將 T／S 寫為 Status。新增苗區第九點說明 Recruit 的 R／O／T 及舊主幹查找，新增表單沒有獨立 Status 欄。
- 修改注意事項時同步檢查 data-entry.md、data-spec.md 及實際選單／後端驗證；規格與實作有差異時明確列出，不能以現行錯誤程式反改研究代碼定義。

## 工作名單與紀錄紙

| 功能 | 程式位置 |
| --- | --- |
| 建立下一次工作資料 | `SeedlingController::prepareSeedlingWorkTables()` |
| 相關文件頁 | `resources/views/pages/fushan/seedling_doc.blade.php` |
| 一般紀錄紙 | `SeedlingPDFController` 與 `seedling_record.blade.php` |
| 分區／新增苗紀錄紙 | `seedling_record_split.blade.php` |

紀錄紙與輸入初始化共用 `SeedlingRosterService::survey()`／`rows()`，只查最新一期正式三表，依整株狀態及枝幹 ht 篩選，不讀 slrecord／record1／record2。無前期枝幹不回溯歷史。PDF 與相關文件頁用此來源，年份／月份由正式前一期推算，不依當天日期或工作表決定。

`entry.prepare`（POST `/entry1/prepare`）呼叫 `SeedlingController::prepareEntry()`，方法開頭確認 is_admin=1。與匯入共用 run.lock，確認六張工作表均空、migration 已備妥 source_id、無未完成匯入，才將共用名單寫入 record1／record2，並準備 slcov1／2；slroll1／2 保持空白。無名單、重複建立、未完成匯入均停止。舊 doc.prepare 僅導向第一次輸入，不再寫資料。

`SeedlingShowentry` 依該次工作表是否有資料，透過 input-preparation 共用元件顯示管理員建立或一般使用者提示；ready 時呈現原輸入介面。此入口不改小苗實驗每月固定批次。

`source_id` 為唯一新增的來源欄位：原名單及歷史主幹補入時指向 seedling_records.id，真正新苗為 NULL。輸入前端、SeedlingAddButton 及驗證改以 source_id 判斷原名單，不再使用 maxid；舊回應 maxid=0 暫留相容。savedata 強制使用資料庫 source_id，忽略用戶端偽造值；新增苗刪除端點拒絕來源非 NULL 的原名單。比對採研究 compareColumns，忽略 source_id。Model FsSeedlingSlrecord1／2 保留既有類別名稱以維持相容，但 table 已映射 record1／2；舊 FsSeedlingSlrecord 不再用於流程。

`2026_12_11_000001_rename_fs_seedling_entry_tables.php` 保留資料改名、加 nullable source_id、以 tag＋本次以前最後一期唯一調查回填（含歷史主幹補入）。新舊工作表同時存在、未完成匯入時停止；down 有資料時拒絕，不為回復而丟棄來源。既有斷點匯入須先用舊版本跑完，再部署改名。新備份 record_YYYYMM；輪替同時辨識舊 slrecord_YYYYMM 並核對同組 census，slroll 備份不處理。

紀錄紙由 SeedlingPDFController 的 record／buildRangeData／buildSafeChunks／streamRecordPdf 產生，既有 PDF 版面及分段輸出保留；共用查詢結果轉為 Fluent 供既有 Blade 的陣列／屬性存取。

## 資料輸入與比對

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面 | `seedling_entry.blade.php`、`seedling_compare.blade.php`、`seedling_note.blade.php` | 輸入入口、比對與正式注意事項；注意事項使用共用 standard 外框、頁首、摘要及卡片 grid |
| 輸入 Livewire | `SeedlingShowentry.php` | Trap 導覽、工作資料查詢及完成狀態 |
| 比對 Livewire | `SeedlingCompare.php` | 研究 scope、Locked 結果快照、每頁 100 項、公版完整結果 Excel |
| 比對 service | `SeedlingComparisonService.php` | 工作表與調查批次核對、研究查詢及共用核心接入 |
| 比對公版 | `EntryComparator`、`data-entry/comparison.blade.php`、`config/data-comparison.php` | 可設定配對、比較、顯示與排序欄位 |
| 表格 Blade | `livewire/fushan/seedling-showentry.blade.php` | 四張 `x-data-entry.handsontable`、標準頁首、卡片、note、導覽及特殊修改對話框 |
| 前端 | `public/js/seedling/entry.js` | 輸入頁 adapter：共用草稿、分頁、錯誤定位、JSON 儲存與特殊操作；舊腳本繼續供其他頁面使用 |
| 共用驗證 | `app/Services/Fushan/SeedlingEntryValidator.php` | 環境、小苗、新增苗及撿到環的儲存／整份複核入口；沿用 `FsSeedlingDataCheck`、`FsSeedlingRecruitCheck` 的研究規則 |
| 儲存 | `SeedlingSaveController.php`、`SeedlingAlternote.php` | 各資料類型寫入、刪除、特殊修改與完成檢查 |

第一次／第二次輸入使用 `components/data-entry/handsontable.blade.php`，由研究專屬 adapter 串接既有 REST API；資料比對使用跨研究核心及結果元件，資料修改的介面與 API 另見 [資料修改](#資料修改)，不納入輸入流程。

### 第一次／第二次輸入的新版元件

- 輸入介面先檢查真實日期、數值型別與下拉合法值，非法內容保留並定位，不送出 API；研究組合仍沿用後端驗證。刪除特殊修改不依賴尚未送出的表單內容。
- `savecov()`、`savedata()`、`saverecruit()`（含漏資料）與 `saveslroll()` 均呼叫 `SeedlingEntryValidator`。新增苗先接受新增專用檢查，再以固定寫入的 Status=A 套用一般小苗研究規則；以 source_id 是否為 NULL 辨識本次新增，避免把舊苗延續的 T 當成新增苗；已存 R／T 新增苗在主表儲存及完成複核時，同時重跑一般與新增苗規則，重號查詢排除本筆 ID。新增苗 Recruit 選項維持 R／O／T，recruit=S 沿用舊苗規則。S 屬於 Recruit，Status 前後端選單、輸入驗證、正式調查修改及匯入均限定 A／G／D／N，拒絕 status=S。
- `saverecruit()` 同批先處理非萌櫱主幹、再處理分支，保留原列索引與草稿順序，因此主幹列位於分支下方亦可正常儲存；主幹驗證失敗不當作已存在。新增分支（含勾選漏資料）先透過 `SeedlingMainStemService::prepare()` 唯讀取得該次工作表主幹，缺少時從有效正式個體／主幹及本次以前最後一期有效調查組成待補入資料。補入主幹採本次期次與分支日期、Status=A；原 ht=-4／-6 時，ht／cotno／leafno 改 -7，其餘沿用歷史值。不連續期次在 alternote JSON other 加「需補中間調查的舊資料」。不存在、軟刪除、merge_to 改號分別提示並阻擋，不復原舊版。
- 待補主幹僅作為 `SeedlingEntryValidator`／兩個研究 Job 的可選驗證背景，不提前寫入；全部驗證成功後以單一 INSERT 寫入主幹與分支。兩次輸入各寫各自工作表，正式資料不變。補入的歷史 T 主幹以有效正式枝幹識別為舊苗，主表儲存與完成複核不誤跑新增重號檢查。已有主幹不重複插入或覆寫特殊修改；完成複核仍不呼叫補入流程。
- `savedata()` 先依資料庫原值呼叫 `SeedlingEntryValidator::normalizeRecruit()`，再驗證與儲存：原 O 且三個量測皆 -2 時轉 S；原 T 保留 T；目前 S 若修改量測且 source_id 對應來源 Recruit 為 O／R，才還原 O。其他 S 不猜測回復。完成複核不呼叫正規化或寫入，僅一般儲存套用轉換。
- `dbhWarnings()` 先以 mb_convert_kana 正規化全形 ASCII，再移除空白，比對 DBH／胸徑的 >／大於／超過 1（含 1.0）等明確模式，跳過否定子句。savedata／saverecruit 回傳 warnings，前端以 warning 回饋顯示但不視為驗證失敗；不依 Note 改量測值。前端仍使用伺服器回傳資料更新 Recruit。
- `SeedlingController::entry()` 從該次 record1／2 安全取得 census，空表或缺表回傳 null，不再從空 slrecord 直接取陣列欄位；無工作名單由既有 Livewire 空狀態提示，不自動建立工作表。
- `finishnote()` 讀取該輸入次別全部環境／小苗／撿到環工作表，交由驗證模組逐筆複核，不呼叫儲存方法，也不寫回補值；不儲存完成旗標、完成時間或操作者。回傳 `pass=0/1`、回饋類型與 `errors`（type／row／id／trap／plot／tag／message）。前端以純文字列出所有錯誤，每筆回報第一項失敗原因。
- 環境表列數少，使用 `x-data-entry.handsontable` 的 `:show-top-save="false"`，僅保留下方儲存與回饋；其餘表格維持上下儲存。
- 使用 `HandsontableEntryLayout`、`HandsontableEntrySession`、`HandsontablePaginationDraft`、`HandsontableUnsavedGuard`、`WorkUnitNavigator`、`DataEntrySaveState` 與 `HandsontableSpecialModification`。
- 四張表格分別以 `fushan-seedling-entry{次別}-{cov/data/recruit/roll}-{Trap}-grid` 識別；技術欄位留在資料物件，不顯示為表格欄位。列高 35、Date 欄寬 120，表格展開高度並由頁面捲動。
- 主表分頁為 20／40 筆；每次儲存送出該 Trap 的完整草稿，沿用既有 REST API，不使用 Livewire 表單逐欄同步。
- Controller 在既有回應中附加 `errors`（row／field／code／message），環境儲存另回傳 `covs`；不變更原本端點、權限及逐筆儲存語意。
- 儲存／刪除期間鎖定對應表格與上下方按鈕；結束後每格明確依欄位規則還原 readOnly，避免 Handsontable cell metadata 殘留處理中的唯讀狀態；切換 Trap 前檢查四張表與特殊修改草稿。換頁與每頁筆數切換先檢查主表。
- 撿到環載入該輸入次別 `slroll1／slroll2` 的全部資料，依 Trap／Plot／Tag 排序，空白列不預填 Trap。新版儲存與刪除送出 `all_traps: true`，回傳全部樣站；未傳此參數的既有端點呼叫仍保留依 Trap 回傳的相容行為。填到最後一列自動新增空白列。
- 後端可能部分成功。環境／主表失敗時保留原草稿；新增苗依 `nonsavelist` 清除已成功列，撿到環以回傳的已存資料合併失敗尾段，避免重試重複新增。
- 環境、小苗、新增苗及撿到環卡片使用表格定寬、靠左版型（`workspace-entry-page--left-panels`／`workspace-grid-panel--table-sized` 與 `HandsontableEntryLayout.sizePanel()`），長 note 在表格寬度內換行；小苗與新增苗的輸入說明保留原文，開啟新增苗／撿到環的按鈕沿用原配色；最後一個 Trap 的「輸入完成」沿用原 `finish finishbutton` 樣式，靠左放在新增苗／撿到環按鈕列下方、兩個輔助表格之前。新增苗萌櫱欄寬 100px，漏資料核取方塊水平置中；右鍵新增列透過 Handsontable `dataSchema` 保留目前 Trap、R、FALSE 與未勾選的預設值。
- 新增苗及撿到環的資料列刪除鈕使用公版 `HandsontableEntryLayout.createDeleteButton()`，統一顯示 X，保留原本確認、刪除及重新載入流程。
- 特殊修改主表欄使用公版便條圖示按鈕與唯讀灰底，內容保留原本 80% 字級、灰字及一般字重，不列入一般資料的儲存後藍色粗體標記；開啟前先儲存主表；使用 `special-modification` 的 `variant="fields"` 米白視窗版型，欄位／值表單寫入原本 alternote JSON，沿用新增苗刪除與特殊修改刪除端點。

### 輸入介面與公版核對（2026-12-08）

已對照 `data-editing.md`、`handsontable.md` 及本研究輸入文件，核對第一次／第二次輸入的頁首與卡片、表格定寬靠左、環境僅下方儲存、主表分頁、唯讀欄位、異動／錯誤標記、新增苗、全站撿到環、特殊修改、刪除及最後一站的完成操作。

- 瀏覽器使用實際 Blade 與 Handsontable，儲存／刪除採模擬回應，涵蓋部分失敗重試、跨頁錯誤、未存保護、處理後解鎖、空主表新增與刪除最後一筆；不寫入現有研究資料。
- PHP 測試核對兩次輸入的元件、環境單一儲存按鈕、空工作單位及完成檢查的成功／錯誤回饋；完成查詢以替身模擬，不修改調查表。
- 新增表沒有獨立 Status 輸入欄，原文件誤列已修正；特殊修改的 JSON 內容以純文字呈現，保留小字灰底，不作 HTML 解析或一般儲存後的藍色粗體標記。
- 整份完成複核已與各表儲存共用後端驗證入口；測試涵蓋有效日期、零值、量測與狀態關聯、新增重號、錯誤位置及唯讀複核。

### 跨研究資料比對（2026-12-08）

- `SeedlingCompare` 為 Livewire adapter，`SeedlingComparisonService` 查詢 mysql3 的六張工作表並核對調查年月／census，依 `config/data-comparison.php` 指定三類配對與比較欄位，再呼叫 `App\Support\DataComparison\EntryComparator`。載入完整資料前呼叫共用核心的 assertQueryDatesComplete，以 exists 檢查三類資料的兩次已存日期；NULL、空白或 0000-00-00 即以 DomainException 停止。Livewire 設定 comparisonError，由「比對結果」卡片顯示未完成原因，不彈出視窗，也不顯示筆數、差異表或 Excel；日期通過才載入資料並核對批次。日期規則不在小苗 service 重複定義。逐欄核心不寫入資料；日期前置檢查僅作唯讀存在性查詢。
- 頁面走 workspace slot，使用 `x-data-entry.comparison`；小苗顯示類型、Trap、Plot、Tag，每木由自己的設定顯示座標與 stemid。兩者使用同一個結果卡片、表格及分頁，不把每木排除規則帶進小苗。
- 比對現在取聯集，先阻擋任一次缺日期，再列出單邊環境缺漏及配對鍵重複；撿到環雙邊皆空為合法。既有欄位範圍與 PHP 寬鬆比較保留，環境 042 排除及撿到環 Note 不比對也保持原規則。完整欄位與差異見[資料輸入](data-entry.md#資料比對)。
- hasCompared、結果鍵、rows、摘要及頁數使用 Locked，各 action 重查 scope；全部結果存 session 專屬鍵，每頁 100 項。重比對先移除舊結果，缺表、不同批次、失敗或過期不得顯示舊相符。
- Excel 由 `DownloadsComparisonExcel` 與 `ComparisonExcelExporter` 共用產製，沿用 `SimpleXlsx`；下載 session 完整快照，不限當頁。研究設定檔名前綴 fushan_seedling_compare 及 seedlingDisplayColumns。每次重查 scope 與快照有效性，不查寫研究表。比對 PDF 的 route、action、Blade 與 session comnote 文字產生流程已移除；紀錄紙 PDF 保留。
- 測試使用獨立 SQLite，核對環境複合鍵、苗木／撿到環 Tag、重號、缺漏、長文字 escaping、特殊修改、系統欄位排除、批次不合、重新比對、分頁、過期及權限；比對前後資料快照一致。本機既有資料另以唯讀 service 查詢核對可執行，不改寫研究表。

## 資料修改

資料修改獨立於資料輸入與比對，規格集中於 [資料修改](data-modification.md)。個別編號查詢不讀取 record1 關聯，以有效正式 Stem 為優先，僅無有效列時才查歷史 Stem。儲存前的 assertSeedlingUpdateScope 核對來源 id，不容許修改查詢範圍之外的小苗。

| 功能 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面與載入 | `SeedlingUpdatebackdata.php`、`seedling-updatebackdata.blade.php`、`seedling_update.blade.php` | 特殊修改、個別編號修改、完成標記與分支篩選 |
| 儲存與刪除 | `SeedlingSaveController::saveupdate()`／`deleteupdate()` | 管理員限定，正式資料修改、完成狀態及刪除連動 |
| 改號計畫 | `SeedlingRenumberingService::plan()`／`apply()` | 完整性／衝突檢查、複製新列、軟刪除與 merge_to id 鏈 |
| 工作資料表 | `seedling.js::seedlingUpdateTable(..., "work")` | record1 除 census／系統識別外可編輯、完成核取、新舊 recruit=N 單筆刪除 |
| 正式三表 | `seedling.js::seedlingUpdateTable()` | 共用 Handsontable、欄寬與下拉選單 |

特殊修改模式同步存在的 record1；個別編號修改的儲存與改號只處理正式三表，不會同步修改 record1／record2。刪除則維持資料修改文件定義的分支／整株連動，不與改號同步規則混用。

正式三表共用儲存按鈕；record1 依可編輯欄位快照只送 work_id 與實際異動欄位，修改僅存回 record1，census／系統識別欄位不接受修改；record1 的右鍵新增列以 _new_work 標記並由 seedling-work-added 併入完整 workRows；只預帶 census／year／month 的空白列不送出，新增 census 由後端有效工作表唯一期次決定，新增與修改共用 validateSeedlingWorkUpdates 以同批最終工作資料驗證，完成狀態以修改前的 tag 群組同步。前端以可編輯欄位快照篩出異動列，後端仍核對實際差異，避免無修改寫入；record1 以交易內已鎖定的來源列比較異動，驗證時批次取得修改後資料，同一 mtag＋census 的關聯資料於單次請求內只查詢一次，已通過的同一工作列不重複執行關聯驗證；每列欄位驗證、重號檢查及整批交易回復維持不變。資料修改頁的新增、修改、改號及刪除均不更新 seedling，最後匯入大表時才重建。選擇編號右側的 nextUnfinished 依已儲存狀態循環跳至下一個未完成 tag。records 的既有 census／year／month／tag 在前後端唯讀，右鍵新增列以 Handsontable 綁定陣列中的原始列物件併入完整 masterRows（getSourceDataAtRow 回傳副本，不可作為草稿來源），刪除新增列亦以綁定陣列及實體列索引定位，保留分支篩選／已刪除顯示切換前的新增內容；新增列可編輯 tag 與調查欄位。saveupdate 的 prepareSeedlingNewRecords 在任何寫入前檢查必填、有效實際 date、census 對應唯一年月、有效枝幹範圍及 tag＋census 重複，空白列略過，合法新列新增至正式 seedling_records。頁面沿用共用 table-width 卡片，note 不決定頁寬；目前以編輯欄位快照判斷 dirty，使用 HandsontableUnsavedGuard.show 顯示未儲存／儲存中提示，編號、模式與連結導覽改為確認放棄未儲存內容，確認後清除目前草稿；資料庫刪除仍阻擋未儲存修改；beforeunload 防護重新整理／關閉。儲存期間鎖住四張 Handsontable 的編輯、完成核取及正式調查新增。四張 Handsontable（含工作資料與完成狀態）已接 HandsontableEntrySession，readRows 取得完整未篩選資料；篩選後的列索引映射回完整草稿，重建 instance 後沿用 session 修改標記與錯誤。DataEntrySaveState 共用儲存／刪除的處理狀態，HandsontableUnsavedGuard 逐表防護。sessionStorage 以使用者／模式／tag／表別隔離草稿，基準一致才還原；基準不同保留舊草稿供下載，鎖定修改至人工捨棄並重新載入。saveupdate 的 errors 使用送出群組＋列索引＋可判定欄位，前端映射完整資料並取消分支篩選後定位；無特定欄位的驗證以整列標示。成功儲存後清除草稿，由 Livewire 重新載入正式資料。

## 資料處理

| 功能 | 程式位置 | 責任 |
| --- | --- | --- |
| 資料整理並匯入大表 | `SeedlingImport.php`、`SeedlingImportService.php`、`seedling-import.blade.php`、`seedling_import.blade.php` | 前置檢查、問題轉特殊修改、備份、正式匯入、整併表重建／備份、工作表清空及最近四次備份輪替；頁面使用共用工作區頁首與流程／檢查卡片 |

SeedlingComparisonService 不保存比對通過紀錄；先完成比對為使用者操作流程，匯入不要求通過紀錄，仍檢查特殊修改完成旗標及實際資料關聯。SeedlingImport::mount 僅呼叫 preliminaryStatus 作唯讀前置確認：有效 record1 存在、日期全數填齊、特殊修改全部完成；未符合時留在本頁提醒並停用操作，不執行完整檢查或寫入。check／import 亦重新確認；未完成匯入進度則保留手動核對與接續能力。須手動按「開始檢查」，檢查通過前不允許匯入。SeedlingImport::check 自動將工作列的實際問題以「匯入前檢查：…」記入 alternote JSON 的 other，保留原內容、不重複附加並重設完成標記；列表每筆僅顯示一個問題，不提供輸入框或加入按鈕、不自動跳頁，由使用者自行前往特殊修改。檢查通過／匯入完成與失敗回饋使用 app-feedback-note 的 success／error 公版樣式，由 Locked 的 importNoteType 決定，不以訊息文字推斷。SeedlingImportService 以 current.json 保存階段與來源指紋、檔案鎖阻擋重入，備份核對完整內容，清空時鎖住工作表防止刪除變更／新資料；中斷重試核對既有內容後接續。操作中的資料表使用 InnoDB；DDL 與檔案進度仍不保證全流程 rollback，不可刪除進度檔重跑。備份名稱沿用年月，新 record 及舊 slrecord／slcov／slroll／seedling 依表內 census 保留最近四次，無法判定時停止輪替並提示。slroll1 匯入 seedling_roll 時以排序後的內容清單核對，允許同期重複 tag；檢查頁顯示撿到環筆數。

正式表為 seedling_individuals、seedling_stems、seedling_records、seedling_cov、seedling_roll；工作表與備份見 [資料說明](data-spec.md#三雙次輸入工作表)及 [資料處理](data-processing.md)。

## 資料檢視

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| Livewire | `SeedlingDataviewer.php` | `seedling` 整併表查詢、篩選、白名單排序及分頁 |
| Blade | `livewire/fushan/seedling-dataviewer.blade.php` | 篩選列、結果表格與共用 partial |
| 頁面 | `seedling_dataviewer.blade.php` | Livewire 入口 |

## 資料下載

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面 | `seedling_download.blade.php` | 起訖 census 選擇 |
| 入口 | `SeedlingController::download()` | census 清單與預設範圍 |
| 欄位設定 | `SeedlingController::seedlingDownloadFields()` | 共用下載標題列、後台欄位意義、來源與判讀提示 |
| 匯出 | `SeedlingController::downloadAllSeedling()` | 正式三表查詢、軟刪除排除及 TXT 回應 |

後台下載欄位表與 TXT 標題共用 `SeedlingController::seedlingDownloadFields()`；Status 說明限定 A／G／D／N，S 歸於 Recruit。起訖 census 由 validSeedlingResearchRange 整理為較小至較大值，檔名使用整理後範圍。本機實際產檔核對結果見[資料下載](data-download.md#下載後查核)；完整資料表結構見[資料字典](data-dictionary.md)。

舊端點 `GET /admin/fushan/seedling/download/seedling` 無現有頁面連結或程式呼叫，已移除路由與 `downloadSeedling()`，不再提供整併表全欄位匯出。現行下載統一由下載頁的 `downloadAllSeedling()` 依 census 範圍輸出 20 欄白名單（含 2026-12-17 新增的物種代碼 sp）。

## 研究成果

| 功能 | 程式位置 |
| --- | --- |
| 頁面與項目 API | `SeedlingController::researchOutput()`、`researchOutputItem()` |
| Blade | `seedling_research_output.blade.php`、`partials/seedling_research_output_item.blade.php` |
| 圖表計算說明頁 | `seedling_research_output_method.blade.php`、`researchOutputMethod()` |
| 組成圖 | `resources/scripts/seedling_composition.R` |
| 生長圖 | `resources/scripts/seedling_growth_histograms.R` |
| DOCX | `downloadResearchOutputCompositionDocx()`、`downloadResearchOutputSurvivalGrowthDocx()` |
| 暫存資產 | `ManagesResearchOutputAssets` concern 與 asset route |

植物組成與存活生長的比較範圍由 `seedlingSurvivalGrowthComparisons()` 統一產生：最新 4 個相鄰調查間隔，加上所選範圍最舊至最新的前後比較。計算細節見[圖表計算說明](research-output-method.md)。

## 維護原則

- 操作、欄位或資料判讀變動時，更新對應頁籤文件。
- Route、類別、Blade、JavaScript、資料表或權限變動時，更新本文件。
- 已完成項目移出 README 待辦，規格保留於對應單元；尚未完成的驗證、盤點與復原演練統一追蹤於 [README 待辦事項](README.md#待辦事項)。
- 資料修改的欄位、驗證、刪除範圍、交易及草稿行為須依[維護與回歸檢查原則](data-modification.md#維護與回歸檢查原則)驗證，區分自動測試與實際瀏覽器操作結果。
- 修改舊版共用 `createHandsontable()` 時，同步回歸測試福山小苗、種子及其他仍使用舊架構的頁面。
- 執行正式匯入或工作表整理前先備份 `fs_seedling`，並記錄 census 與備份表後綴。

### 下拉選單公版接入

小苗輸入的環境、小苗、新增苗、撿到環四張表，以及資料修改的正式三張 Handsontable，建立後均呼叫 `HandsontableEntryLayout.bindDropdowns(hot)`；autocomplete／dropdown 的裁切、箭頭事件、窄螢幕末列預留空間及取消／destroy 清理由公版負責，規範見 [Handsontable 公版](../../../interface-specs/handsontable.md#下拉選單顯示與生命週期)。不另保留資料修改專屬的選單事件及根容器 overflow CSS。既有研究 `.seedling-update-fit-table` 完整展開列高設定仍保留。

最初只修外框，仍被 Handsontable 根容器 overflow:hidden 裁切；後續只測 beginEditing 也漏掉箭頭 afterBeginEditing → afterSelectionEnd 的順序。本次公版驗收包含實際箭頭事件、候選位置命中、選取後再次展開，以及小苗環境、小苗物種、新增苗末列的手機與桌面操作，Esc 後預留高度會清除。

福山每木舊資料修改頁的 autocomplete 直接放在卡片內，未包小苗的水平捲動外框。此次不更動其舊架構；新版公版輸入表則統一接共用處理。物種來源、strict、allowInvalid 及唯讀規則均維持各研究原設定。

### 樣站選單與前後導覽同步

樣站選單以受未儲存檢查保護的 `SeedlingEntry.navigate()` 呼叫 Livewire，未直接綁 wire:model。使用者先手動選站後，Livewire morph 更新 option 的 selected 屬性可能無法同步瀏覽器保留的選取狀態，造成前後導覽返回該站時選單空白。`seedling-entry-data` 在 requestAnimationFrame 內依實際載入資料更新 trap 後，明確指定選單 value；失敗或取消切站仍沿用既有回復機制。驗收包含手選 8 → 下一站 9 → 上一站 8，以及重複來回。

## InnoDB 與交易範圍

引擎清單及部署見[資料說明](data-spec.md#操作中資料表的儲存引擎)。saveupdate 與 deleteupdate 各以 mysql3 transaction 保護正式三表及適用的工作資料；整株刪除亦在交易內。不於資料修改頁更新 seedling，分析表保留至最後匯入大表才重建。prepareEntry 的雙次名單與環境表填入亦使用單一交易。匯入仍採階段進度，但 rebuildAnalysis 的刪除、插入與筆數檢查有獨立交易，避免失敗留下空分析表。

管理員修改以 SeedlingEntryValidator::managementIndividual／managementRecord 共用日期、數值及主分枝檢查；FsSeedlingDataCheck 的 comparePrevious=false 僅用於歷史更正，跳過最新子葉數限制。censusPeriods 提供既有期次及唯一年月，Livewire 將有效選項放入頁面 JSON 及 seedling-update-data 事件，新增列 census 改動自動帶入唯讀 year／month。後端重新查期次、鎖定有效枝幹及重號紀錄，拒絕任何已存在的 tag＋census（含軟刪除），不信任前端年月或下拉選項。所有列寫入後於同一交易內驗證同批最終資料，失敗全部還原。
