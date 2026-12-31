# 福山種子雨程式維護對照

> 文件維護日期：2026-12-21

本文件供程式維護使用；使用者操作與資料判讀請回到各功能文件。

種子雨所有功能頁統一由 `layouts/seeds.blade.php` 輸出 `.content > main.workspace-content-page.workspace-content-page--centered`，頁面內容使用 `@section('workspace')`。舊版 `.right`、`rightbox` section 與行內 grid 已不再使用；各頁內部卡片與功能仍依排程逐頁公版化。

共用 `AdminTaskReminder` 的種子雨審核待辦與「名錄有新種類」（`FushanSeedSpeciesService::unlistedInData()`）只在 `admin.fushan.seeds.*` 工作區路由載入及顯示；待審使用者提醒則在所有管理工作區顯示。工作項目選擇頁的福山種子雨卡片只顯示「有資料待審」提示。

## 導覽與頁面

| 功能 | 主要程式 |
| --- | --- |
| 共用 layout／導覽 | `resources/views/layouts/seeds.blade.php`、`components/workspace-navigation.blade.php` |
| 相關文件 | `SeedsController::seeds()`、`seeds_doc.blade.php` |
| 資料輸入流程 | `SeedsController::workflow()`、`seeds_workflow.blade.php` |
| 輸入注意事項 | `SeedsController::note()`、`seeds_note.blade.php` |
| 物種名錄 | `public/js/seeds.js` 開啟公開 `/splist`；不另設種子雨後台 route。 |
| 資料輸入 | `SeedsController::entry()`、`SeedsShowentry`、`seeds-showentry.blade.php` |
| 資料修改 | `SeedsController::updateBackData()`、`SeedsUpdatebackdata` |
| 名錄管理 | `SeedsController::splistManage()`、`SeedsSplistManage`、`seeds-splist-manage.blade.php`；route `admin.fushan.seeds.splist-manage`（admin middleware）。名錄外種類：`data-grid.js` 種類欄不限選單，`SeedsSaveController` 儲存回應帶 `unlisted_species`，由 `seedsPage.showUnlistedSpecies()` 顯示提醒 |
| 單次 census 資料檢視 | `SeedsController::dataviewer()`、`SeedsCensusDataviewer`、`seeds_census_dataviewer.blade.php` |
| 歷年資料檢視 | `SeedsController::showdata()`、`SeedsDataviewer` |
| UNKNOWN | `SeedsController::unknown()`、`unknownData()`、`SeedsUnknown`、`SeedsUnknownData` |
| 資料下載 | `SeedsController::download*()`、`seeds_download.blade.php` |
| 圖表計算說明 | `SeedsController::researchOutputMethod()`、`seeds_research_output_method.blade.php` |
| 研究成果 | `SeedsController::researchOutput*()`、`seeds_research_output.blade.php` |

## 輸入與正式資料

| 程式 | 用途 |
| --- | --- |
| `SeedsShowentry` | 建立／修正 dateinfo、決定待輸入 census、開啟 record1、略過 census。 |
| `SeedsSaveController` | record1 與 fulldata 的既有新增、更新、刪除及 UNKNOWN 正式資料修改；舊的直接完成匯入入口已停用。 |
| `SeedsWorkflowController` | 整期檢查、送審、補件、檔案、送審資料檢視、Handsontable 批次審核儲存、審核明細、匯入大表（`importData()`）與結案（`close()`）。審核中與待結案期次共用 `openDateinfo()`；完整資料檢查、表格儲存與標記刪除仍以 `pendingDateinfo()` 限定 `pending_review`。 |
| `components/fushan/seeds-review-handsontable.blade.php`、`public/js/seeds-review-grid.js` | 管理員完整資料檢查的共用 Handsontable 介面與整表儲存。 |
| `public/js/seeds/data-grid.js` | 一般資料輸入、正式資料修改與 UNKNOWN 正式資料使用的原生 Handsontable 共用元件。 |
| `components/fushan/seeds-review-items-table.blade.php` | 輸入完成檢查、調查者補件及管理員審核共用表格；依 `row_uuid` 將同一筆資料併為一組。 |
| `components/fushan/seeds-review-edit-dialog.blade.php` | 管理員審核表「修改資料」小視窗。 |
| `components/fushan/seeds-review-delete-dialog.blade.php` | 檢查事項表「刪除資料」的原因小視窗；每頁放一個，不可置於隱藏區塊內。 |
| `public/js/seeds/save-adapter.js` | 種子雨各輸入介面共用的儲存狀態、後端資料同步與 `checknote` 錯誤處理。 |
| `SeedsReviewService` | 整期基本驗證與歷史資料檢查事項清單同步。 |
| `FsSeedsCheck` | census、Trap、重複鍵及 Code 1–6 欄位驗證。 |
| `SeedsAddButton` | 將資料整理成前端表格所需格式與刪除操作欄。 |
| `FushanSeedSpeciesService` | 合併種子雨名錄與植物名錄來源。 |
| `App\Support\Fushan\SeedTrap` | 統一 Trap 驗證與三碼格式；接受 `2`、`02`、`002`，寫入 `record1` 與 `fulldata` 前一律正規化為 `002`。 |
| `SeedsDateinfoSyncService` | `saveDateinfo()` 統一計算及交易寫入日期歸屬；`buildAssignments()` 為共用算法。 |
| `public/js/seeds.js` | 串接共用資料表元件，處理分頁、排序、儲存回應、刪除及完成操作。 |

`SeedsSaveController::savedata()`／`savedata1()` 的 record1 儲存由 saveRecordBatch 包在 mysql2 transaction，保留原本「先存入、checknote 提示」流程。寫入後以 SeedsReviewService::validateCensus 重查整期有效資料並更新有差異的 checknote，同批及與已存資料重複的所有列皆標示「重複。」；刪除後亦重查，清除已解決的重複提示。回傳 partial 代表資料已儲存，前端套用完整後端資料後在檢查欄定位，不改為 HTTP 422 或整批阻擋。admin_deleted 列不納入有效資料驗證。工作表須為 InnoDB。

正式表與 UNKNOWN 正式資料的儲存同樣包在 mysql2 transaction（fixlog 為 MyISAM，不受回滾影響），但重複不採「先存再標示」：`SeedsSaveController::formalDuplicateResponse()` 在任何寫入（含刪除 nothing）之前，以本次送出套用後的狀態檢查新增列與改變 census＋trap＋csp＋code 的列，有重複即整批回傳 `ok: false`。`fulldata` 目前無此組合的唯一鍵。測試見 `tests/Unit/FushanSeedsFormalDuplicateSaveTest.php`。

`2026_12_15_000001_allow_fs_seed_record_duplicates_for_validation` 將 record1 的 census＋trap＋csp＋code 唯一索引改為一般索引，不修改資料；先建立一般索引，再移除舊唯一索引，保留 census 外鍵所需索引。初建工作流程的 migration 亦改建一般索引。row_uuid 與審核列 id 關聯維持原規則，輸入檢查、送審與結案仍由程式驗證重複；down 若存在任何重複組合（含審核刪除列）即停止，不刪除資料來恢復唯一索引。部署須先 audit、備份，再從預設連線執行 migration；先前失敗批次可能已部分寫入，須依紀錄紙核對，不自動合併或重送。

種子雨輸入、正式資料修改與 UNKNOWN 正式資料皆以 `HandsontablePaginationDraft` 顯示分頁，研究端設定 `pageSize = 29`；不再呼叫舊版 `processDataTable()`、`pages()` 或以 `.prev/.next` 屬性保存頁碼。

Grid id 及儲存關聯已收斂為公版契約：

- 一般輸入：`seeds-entry-{census}-grid`
- 空白新增：`seeds-entry-new-{census}-grid`
- 正式資料修改：`seeds-formal-{census}-grid`
- UNKNOWN 正式資料：`seeds-unknown-grid`

所有上下儲存按鈕均以 `data-data-entry-save="{gridId}"` 綁定，不再使用 `datasave*`、`newdatasave*` 或 `save-name`。總筆數只更新 `{gridId}-total`，避免全域 `.totalnum` 影響同頁其他元件。實際 endpoint、payload、`checknote`、partial 成功與正式表行為仍由種子 adapter 處理。

正式資料修改頁已完成單頁公版化：使用標準工作區頁首、census 工作單位導覽、`<x-data-entry.note>`、`<x-data-entry.handsontable>`、上下儲存操作及共用分頁。切換 census、切換頁次及改變排序均經未儲存防護；正式資料的新增、修改、刪除、`fixlog` 與 `checknote` 仍由種子研究 adapter 及後端流程處理。

正式資料修改入口會直接彙整 `fulldata.checknote` 非空白的 census 與筆數；此提示以資料庫為準，不依賴瀏覽器暫存。進入 census 後，前端先依正式資料固定排序，再自動切到第一筆未修正錯誤所在頁。所有非空白檢查欄均持續套用公版錯誤格與紅字，不只顯示當次儲存回傳的錯誤。

正式資料修改頁已停止引用舊 `.entrytablediv`、`.pages`、`.simplenote` 與 `.fs100` 排版。這些 selector 暫留於舊 CSS 是因其他尚未逐頁驗收的種子介面仍可能使用；待全文搜尋確認所有引用者完成遷移後再刪除，不得讓其覆蓋資料管理公版。

「送審資料」使用通用表格清單頁骨架，不另設卡片外頁面標題；外框與主卡片皆使用 `table-width`，依清單實際寬度收合並置中；調查者「審核結果與補件」也使用 `table-width` 詳情頁骨架，檢查事項與掃描檔分為兩張公版卡片；「送審完整資料」的頁首、說明與主卡片同樣使用 `table-width`，依完整資料表寬度形成同一個置中的內容單位，修改、刪除及備註欄使用共用狀態樣式。完整資料由資料庫依 `id` 排序並每頁顯示 29 筆（匯入後管理員完整資料檢查的唯讀表格相同），使用 `<x-data-table.pagination>`；未刪除筆數與管理員修改筆數皆以整個 census 查詢，不受目前頁限制。照片上傳、補件狀態與管理員操作統一由種子雨共用 `seeds-review-items-table` 元件依 `mode` 控制；其頁面外框與 HTML 表格使用資料管理公版，但研究流程不抽成全站元件。

送審流程的 redirect 成功訊息與 Laravel validation errors 統一使用全站 `<x-app-feedback>`；不保留種子雨專屬訊息 partial。

檢查事項狀態為 `confirmed` 後，照片相簿不顯示刪除操作；照片刪除端點亦會回傳 409 拒絕刪除，不能只依賴前端隱藏按鈕。

「調查資料掃描檔」使用通用表格清單頁，外框與主卡片皆使用 `table-width`，並搭配篩選工具列、一般資料表及 `<x-data-table.pagination>`；資料庫每頁查詢 50 筆，census 與掃描檔狀態篩選透過 query string 保留。上傳、取代與管理員確認新版仍屬種子雨流程功能。

「資料審核」不另設卡片外頁面標題；「資料審核｜待審核批次」為 `.text_box` 內的 `h2 + hr`，批次統計使用 `.workspace-page-meta`，清單使用 `.data-table-wrap`。頁面使用 `--table-width` 與 `.workspace-grid-panel--table-width`，讓整張卡片依實際表格寬度收合並置中；回饋訊息放在主卡片標題下方。待審核批次維持全部列出，不因版型整理改變審核順序、操作或權限。掃描檔欄直接提供 PDF 連結；狀態為 `reuploaded` 時同格提供「確認新版」操作，Controller 會一次載入目前批次的掃描檔，不在 Blade 查詢資料庫。

「輸入檢查與送審」、「完整資料檢查」及「管理員審核」均使用 `table-width` 外框與主卡片；輸入檢查頁另套用既有 `workspace-entry-page` 等寬卡片規則，使基本檢查、檢查事項與掃描檔三張卡片依最寬表格等寬。基本檢查通過後，送審操作直接顯示於第一張卡片，照片與掃描檔不作為送審前置條件。四個詳情頁使用卡片外的共用頁首，標題為「所屬入口｜頁面名稱」，期次與日期獨立置於下一行。送審端的「完整資料」「審核結果與補件」，以及管理員的「完整資料檢查」「管理員審核」，均在列表入口與頁間切換使用同一名稱，主卡片不另加重複頁面名稱的 `h2 + hr`。其餘功能卡片（如「調查資料掃描檔」「審核內容」）標題使用 `h2 + hr`，返回、送審、掃描檔確認及結案操作使用 `.workspace-action-row`。完整資料檢查的說明使用 `.workspace-note`。管理員審核頁首會顯示具名的調查資料掃描檔連結，若為新版待確認狀態則同列提供確認按鈕；完整資料檢查頁也顯示相同格式的掃描檔連結。三頁不再使用 `seeds-workflow-page`、`seeds-page-title`、`seeds-section-title`、Blade 內資料庫查詢或行內排版樣式；研究專屬驗證、Handsontable 審核、照片補件及結案交易維持原流程。

完整資料檢查頁尚未有掃描檔時，頁首原連結位置以共用 `.workspace-text--danger` 顯示紅字「調查資料掃描檔：尚未上傳」；已有檔案時維持 PDF 連結。

管理員完整資料檢查使用共用 `<x-data-entry.handsontable>` 結構、上下儲存回饋及 `<x-data-entry.pagination-navigation>`（表格下方以 `bottomToolbar` slot 加一組 `suffix="-bottom"` 分頁），由 `HandsontablePaginationDraft` 保存完整 draft，每頁顯示 29 筆。表格高度隨該頁列數展開，不建立 Handsontable 內部捲軸；管理員修改、刪除、檢查錯誤與審核數量標記仍由 `SeedsReviewGrid` adapter 處理。換頁前若有未儲存修改，必須先儲存；儲存時送出完整 draft，不得只送目前頁。

「審核內容」是完整資料卡片之外的獨立 `.text_box`，初始為隱藏；只有點選審核欄的「內容 N」後才顯示對應資料並移至該卡片。卡片內仍使用共用 `.data-table-wrap` 表格結構，照片、補件與確認操作保留種子雨研究 adapter。

正式 `fulldata` 的新增、更新及刪除會寫 `fixlog`；其內容不是完整快照，不能視為完整回復機制。

一般輸入、完整審核、檢查事項、正式資料匯入與資料檢視篩選均須呼叫 `SeedTrap`，不得在各功能重複撰寫 Trap 補零規則。

碎片 3 數量的紀錄制度以 census 404（2010-06-02）為界。census 403 以前的非 Code 3 資料可能保留 `fragments = NA`；儲存歷史正式資料時，`FsSeedsCheck` 不套用現行「空白或 0」限制，也不改寫原值。census 404 起則維持現行規則。Code 3 仍依其專屬碎片數驗證，不受此例外影響；`viability` 規則亦不變。

送審後的自動確認在 `syncAutomaticItems()` 處理：只對 `record1.admin_modified` 或 `admin_deleted` 的資料，將已不符合任何檢查條件的未確認自動項目設為 `confirmed`、`confirmed_by = FsSeedsReviewItem::AUTO_CONFIRMER`（`system`）；條件再度成立時只重開 `isAutoConfirmed()` 的項目。`createRowReview()` 標記刪除與 `toggleDelete()` 刪除／復原後都會呼叫 `syncAutomaticItems()`，與儲存完整表格相同。

修改既有工作資料由 `SeedsReviewService::updateRow()` 寫入並記錄，整表儲存（`saveTable()`）與單筆修改（`updateRow()`）共用；整表儲存將 `FsSeedsCheck` 訊息存入 `checknote`，單筆修改未通過則直接拒絕。

標記刪除與復原由 `SeedsReviewService::deleteRow()`、`restoreRow()` 處理，管理員審核（`toggleDelete()`，以 `deleted` 指定刪除或復原）與完整資料檢查（`createRowReview()`）共用；`saveTable()` 忽略已刪除的列，也不接受 `admin_deleted`，避免產生沒有原因的刪除。管理員建立的待辦由 `syncAdminItems()` 同步：資料已刪除，或標籤照片要求已由較新的種類／Code 修改取代時設為系統自動確認，條件解除時恢復。

種子活性檢查事項由 `SeedsReviewService::historicViabilityRates()`、`rowViabilityRate()` 與 `isViabilityOutlier()` 處理。歷史基準以物種分組，取 `fulldata` Code 1／2 數值型資料的總 `viability ÷ 總 seeds`（依種子數加權），`seeds <= 0`、非數值及 `NA` 不參與計算。本期逐筆檢查 Code 1／2 且 `seeds ≥ 10`（`VIABILITY_MIN_SEEDS`）、`viability` 為數值的資料，該筆 `viability ÷ seeds` 與歷史基準差值必須 `> 0.15`（`VIABILITY_RATE_TOLERANCE`）才標記 `viability_outlier`，剛好 15 個百分點不標記；沒有歷史資料的物種不建立提醒。改版時由 migration `2026_12_28_000001_resync_fs_seeds_pending_viability_review_items` 只重算 `pending_review` 期次的活性項目（其他自動檢查原因不重算）：已確認的舊活性項目不動；未確認者依新判斷改寫原因、移除活性原因，或在只有活性原因且無照片與補件紀錄時刪除；新判定異常的資料加入活性原因，該筆既有自動項目已確認時改回待確認。送審前及管理員修改後都會執行 `syncAutomaticItems()`；只有 `uncertain_species`（`UNK` 或不在種類名單）自動要求樣本照片，其他自動項目由管理員決定是否補件。送審不檢查照片或掃描檔；未確認的資料確認項目由匯入大表擋下，未確認的標籤照片項目與缺少掃描檔由結案擋下。

## 匯入大表與日期處理

完整欄位轉換、補 nothing、匯入與結案交易、防重複匯入，見[匯入正式大表技術說明](data-import.md)；dateinfo 建立／修改後的日期同步與歷史整理 migration，見[調查日期與歸屬算法](survey-date-assignment.md)。

## 資料表與 Model

| 資料表 | Model |
| --- | --- |
| `dateinfo` | `FsSeedsDateinfo` |
| `record1` | `FsSeedsRecord1` |
| `fulldata` | `FsSeedsFulldata` |
| `splist` | `FsSeedsSplist` |
| `fixlog` | `FsSeedsFixlog` |
| `unknown` | `FsSeedsUnk` |
| `unkphoto` | `FsSeedsUnkPhoto` |

## 下載

| 方法 | 輸出 |
| --- | --- |
| `downloadFulldata()` | 程式指定的 fulldata 研究欄位，再接 dateinfo 日期與歸屬期間欄位。 |
| `downloadFulldataTable()` | 程式指定的 fulldata 研究欄位；不輸出識別、檢核及更新等維運欄位。 |
| `downloadDatainfo()` | 程式指定的 dateinfo 研究欄位，並略過 `not_surveyed` census。 |
| `streamTxt()` | UTF-8 BOM、Tab 分隔的串流 TXT。 |

只下載程式指定的研究欄位；資料表不存在的欄位會略過，新增欄位也不會自動加入下載檔。欄位、順序及說明由 `SeedDownloadFieldCatalog` 指定；修改下載欄位設定時須同步核對下載文件與分析程式。

## 研究成果

| 成果 | 摘要方法 | R 程式 |
| --- | --- | --- |
| 植物組成 | `seedCompositionSummary()` | `resources/scripts/seeds_composition.R` |
| 開花與結果物種數 | `seedPhenologySummary()` | `resources/scripts/seeds_phenology_species.R` |
| Trap 空間分布 | `seedSpatialDistributionSummary()` | `resources/scripts/seeds_spatial_distribution.R` |
| 物種分布 Trap 數 | `seedSpatialSpeciesTrapRows()` | `resources/scripts/seeds_spatial_species_traps.R` |

圖表共用 `research_chart_runtime.R`、`research_chart_style.R` 與 `ManagesResearchOutputAssets`。修改查詢、圖表程式或樣式後須確認快取識別有更新，並測試 PNG、PDF 與中文字型。

## 收集網排除規則

- `SeedTrap::isSurveyTrap()` 統一判斷 001–107 且排除 042；`FsSeedsCheck`、匯入補 `nothing` 及正式資料刪除後補 `nothing` 共用此判斷。既有 042 清理方式見[資料修復紀錄](data-corrections.md#trap-042)。

## 2026 年 12 月資料整理

舊物種表依賴盤點、fruiting_ht 搬移及日期歸屬整理見[資料整理紀錄](data-cleanup.md)，正式資料列的刪改（含 Trap 042）見[資料修復紀錄](data-corrections.md)。
