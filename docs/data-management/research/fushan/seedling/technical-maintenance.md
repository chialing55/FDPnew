# 福山小苗程式維護對照

> 文件維護日期：2026-11-21

本文件集中記錄福山小苗 route、Controller、Livewire、JavaScript、資料表及共用元件。使用者操作與資料判讀以各頁籤文件為準。

## 共用頁面架構

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| Route | `routes/web_admin_legacy.php` 的 `admin/fushan/seedling` 群組 | 套用 `scope:fushan,seedling`；修改與匯入另加 `admin`，下載沿用工作項目 scope |
| Layout | `resources/views/layouts/seedling.blade.php` | 導覽、樣式、Handsontable 與 `seedling.js` 載入 |
| Controller | `app/Http/Controllers/Fushan/SeedlingController.php` | 頁面入口、工作表準備、下載與研究成果 |
| 導覽元件 | `resources/views/components/workspace-navigation.blade.php` | 第一層及資料輸入、資料處理第二層導覽 |

## 工作名單與紀錄紙

| 功能 | 程式位置 |
| --- | --- |
| 建立下一次工作資料 | `SeedlingController::prepareSeedlingWorkTables()` |
| 判斷是否需建立 | `SeedlingController::shouldPrepareSeedlingWorkTables()` |
| 相關文件頁 | `resources/views/pages/fushan/seedling_doc.blade.php` |
| 一般紀錄紙 | `SeedlingPDFController` 與 `seedling_record.blade.php` |
| 分區／新增苗紀錄紙 | `seedling_record_split.blade.php`、`seedling_compare_pdf.blade.php` |

正式資料最新 census 改變或工作表缺少時，相關文件入口可能建立 `slrecord`、`slrecord1／2`、`slcov1／2`、`slroll1／2`。此流程會清空並重建工作表，維護時不可把單純開啟頁面視為完全唯讀。

紀錄紙由 `SeedlingPDFController::record()`、`buildRangeData()`、`buildSafeChunks()` 與 `streamRecordPdf()` 產製。版面位於 `seedling_record.blade.php`；大量資料的分段下載頁為 `seedling_record_split.blade.php`。目前 PDF 標題與檔名年份使用 `date('Y')`，月份則以 census 奇偶推算；若改為工作表 year／month，須同步更新相關文件並測試跨年度產製。

## 資料輸入與比對

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面 | `seedling_entry.blade.php`、`seedling_compare.blade.php`、`seedling_note.blade.php` | 輸入入口、比對與正式注意事項 |
| 輸入 Livewire | `SeedlingShowentry.php` | Trap 導覽、工作資料查詢及完成狀態 |
| 比對 Livewire | `SeedlingCompare.php` | 第一次／第二次資料差異 |
| 表格 Blade | `livewire/fushan/seedling-showentry.blade.php`、`includes/str-main-entrytable.blade.php` | 環境、小苗、新苗、撿到環及特殊修改表格 |
| 前端 | `public/js/seedling.js`、`public/js/create-handsontable.js` | Handsontable、儲存 API、驗證與特殊操作 |
| 儲存 | `SeedlingSaveController.php`、`SeedlingAlternote.php` | 各資料類型寫入、刪除、特殊修改與完成檢查 |

目前屬舊版 Handsontable 架構，尚未使用 `components/data-entry/handsontable.blade.php` 與 `data-entry-grid.js`。重構時須完整回歸測試四種資料區塊、雙次輸入、Trap 切換及特殊修改。

## 資料處理

| 功能 | 程式位置 | 責任 |
| --- | --- | --- |
| 資料修改 | `SeedlingUpdatebackdata.php`、`seedling-updatebackdata.blade.php` | 特殊修改、個別 tag、正式資料更新與刪除 |
| 修改 API | `SeedlingSaveController` 的 update／delete methods | 管理員限定的更新及刪除 |
| 資料匯入大表 | `SeedlingImport.php`、`seedling-import.blade.php` | census 檢查、正式匯入、匯入後備份及工作表清空 |
| 頁面入口 | `seedling_update.blade.php`、`seedling_import.blade.php` | 載入管理員功能 |

資料修改頁也使用共用的舊版 Handsontable helper：`seedlingUpdateTable()` 依工作表、individuals／stems 與 records 三種資料形狀建立欄位後，呼叫 `public/js/create-handsontable.js` 的 `createHandsontable()`。表格建立與基礎操作共用，但欄位組合、排序、儲存、單筆刪除及全部刪除仍由 `public/js/seedling.js` 的資料修改專屬程式處理。它尚未改用新版 `components/data-entry/handsontable.blade.php` 與 `data-entry-grid.js`。

正式表為 `seedling_individuals`、`seedling_stems`、`seedling_records`、`seedling_cov`；工作表與備份表見[資料說明](data-spec.md#三雙次輸入工作表)及[資料處理](data-processing.md#匯入後備份與清空工作表)。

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

後台下載欄位表與 TXT 標題共用 `SeedlingController::seedlingDownloadFields()`；完整資料表資料字典尚待盤點。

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
- 修改舊版共用 `createHandsontable()` 時，同步回歸測試福山小苗、種子及其他仍使用舊架構的頁面。
- 執行正式匯入或工作表整理前先備份 `fs_seedling`，並記錄 census 與備份表後綴。
