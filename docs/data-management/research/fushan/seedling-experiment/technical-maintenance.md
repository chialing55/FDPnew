# 福山小苗實驗程式維護對照

> 文件維護日期：2026-11-20

本文件供程式維護使用，集中記錄小苗實驗的 route、控制程式、畫面、Service、資料來源及共用元件。使用者操作與資料判讀以各頁籤文件為準。

## 共用頁面架構

| 功能 | 程式位置 | 說明 |
| --- | --- | --- |
| Route | `routes/web_admin_legacy.php` 的 `admin/fushan/seedling-experiment` 群組 | 套用 `scope:fushan,seedling-experiment`；只有上傳另加 `admin`，下載沿用工作項目 scope |
| Layout | `resources/views/layouts/seedling-experiment.blade.php` | 定義導覽、共用樣式及輸入頁 JavaScript 載入 |
| 導覽元件 | `resources/views/components/workspace-navigation.blade.php` | 產生第一層與資料輸入第二層導覽 |
| 工作區 Blade | `resources/views/pages/fushan/seedling-experiment/workspace.blade.php` | 依 `page` 顯示相關文件、上傳、輸入注意事項、輸入、檢視或下載 |
| Controller | `app/Http/Controllers/Fushan/SeedlingExperimentController.php` | 各頁入口、上傳、紀錄紙與資料下載 |

## 相關文件與紀錄紙

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 相關文件頁 | `SeedlingExperimentController::documents()` | 取得地被第二期與溫室實驗調查批次摘要 |
| 紀錄紙卡片 partial | `pages/fushan/seedling-experiment/partials/record-paper-card.blade.php` | 顯示月份、筆數、準備及下載操作 |
| 批次服務 | `SeedlingExperimentSurveyService` | 準備固定名單、開始、完成、建立下期及 G 復活 |
| 匯出服務 | `SeedlingExperimentRecordPaperExporter` | 產生地被第二期與溫室 Excel 紀錄紙 |

## 資料上傳與資料匯入大表

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面入口 | `SeedlingExperimentController::upload()` | 顯示各歷史資料集筆數 |
| 上傳處理 | `SeedlingExperimentController::storeUpload()` | 驗證 XLSX、CSV、ODS 與 50 MB 上限 |
| 試算表服務 | `SeedlingExperimentSpreadsheetImporter` | 保存 raw、重建 cleaned、依日期續傳資料匯入大表 |
| 第一期整理 | `Phase1RawStatusNormalizer` | 套用第一期共通與人工確認修正 |
| 第二期整理 | `Phase2RawStatusNormalizer` | 套用第二期共通與人工確認修正 |
| 正式資料服務 | `Phase1FormalDataImporter`、`Phase2FormalDataImporter`、`GreenhouseFormalDataImporter` | 將 cleaned 寫入 `experiments`、`plots`、`individuals`、`records` |

歷史 raw、cleaned、資料匯入大表規則與結果見[歷史資料匯入整理](historical-data-import.md)，正式資料模型見[小苗實驗資料說明](data-spec.md)，固定人工修正見第一期與第二期修正紀錄。這一組程式屬小苗實驗專用資料流程，沒有抽成跨工作項目的上傳元件。

## 資料輸入

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面入口 | `groundcoverPhase2()`、`greenhouse()` | 以不同 experiment code 顯示共用輸入介面 |
| Livewire | `app/Http/Livewire/Fushan/SeedlingExperimentEntry.php` | 調查批次、分組導覽、開始輸入、G 復活、儲存及完成本期 |
| Livewire Blade | `resources/views/livewire/fushan/seedling-experiment-entry.blade.php` | 顯示輸入資訊、分組導覽與共用 Handsontable 元件 |
| 儲存服務 | `app/Services/Fushan/SeedlingExperimentEntrySaveService.php` | 身分欄位核對、A／D／G 驗證、逐筆寫入、補登與完成檢查 |
| 調查批次服務 | `SeedlingExperimentSurveyService` | 固定名單、調查日期、完成狀態及下一期建立 |

已使用的共用輸入元件：

- `resources/views/components/data-entry/handsontable.blade.php`
- `public/js/data-entry-grid.js`

頁面結構使用[工作區共用版型](../../../interface-specs/workspace.md)的 `workspace-content-panel`、`workspace-content-notice`（由 `<x-data-entry.note>` 輸出）、`workspace-grid-section`、`workspace-grid-toolbar`、`workspace-grid-viewport` 與 `workspace-grid-actions`；地被實驗第二期與溫室實驗的輸入頁是此版型的範本。

小苗實驗專屬前端行為：

- `public/js/seedling-experiment-entry.js`：處理 A／D／G 切換時的量測值自動帶入，不屬於跨研究共用規則。

共用層管理 Handsontable instance、完整 draft、儲存狀態、錯誤定位與一致的表格尺寸；小苗實驗專屬 JavaScript、Livewire 與 Service 管理欄位、分組、A／D／G、量測識別值及恢復追蹤。共用邊界依[Handsontable 資料輸入介面規範](../../../interface-specs/handsontable.md)。

實際分頁設定：

| 輸入類型 | 表格內分頁 | `pageSize` | 說明 |
| --- | --- | --- | --- |
| 地被實驗第二期 | 不啟用 | — | 單一 Plot 的資料完整顯示 |
| 溫室實驗 | 啟用 | 49 | 載入本期完整 draft，再依紀錄紙調查順序切換顯示範圍 |

兩者切換 Plot 或頁次前均套用未儲存防護；有 dirty 資料時必須先儲存。上述數值及啟用狀態屬小苗實驗設定，不是 Handsontable 公版預設。

兩頁的 grid id 依公版命名為 `seedling-groundcover-phase2-entry-grid` 與 `seedling-greenhouse-entry-grid`。上下儲存按鈕只使用 `data-data-entry-save` 連結該 grid；已移除舊 `seedling-experiment-entry-hot` 與只負責排版的 `.entrytablediv`。A／D／G 帶值仍為小苗研究 adapter 行為。

小苗表格沒有 dirty 異動時，儲存按鈕只回覆「沒有資料異動」，不呼叫後端。因此前期 D 所產生的 D／-4 預帶畫面不會在使用者尚未編輯時被寫成本期資料。

## 資料檢視

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面入口 | `SeedlingExperimentController::data()` | 顯示資料檢視工作區 |
| Livewire | `app/Http/Livewire/Fushan/SeedlingExperimentDataviewer.php` | 資料集切換、查詢、篩選、白名單排序及資料庫分頁 |
| Livewire Blade | `resources/views/livewire/fushan/seedling-experiment-dataviewer.blade.php` | 三個資料集頁籤、篩選列及結果表格 |
| 正式資料 | `experiments`、`plots`、`individuals`、`records` | 依 experiment code 限定資料範圍 |

已使用的共用資料檢視 partial：

- `dataviewer-styles`
- `dataviewer-summary`
- `dataviewer-pagination`
- `dataviewer-sortable-heading`
- `select-filter`
- `numeric-filter`

## 資料下載

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 入口 | `SeedlingExperimentController::download()` | 顯示三個正式資料集下載項目 |
| Route | `admin.fushan.seedling-experiment.download.txt` | 限定三個 experiment code，並沿用 `scope:fushan,seedling-experiment` |
| 匯出服務 | `app/Services/Fushan/SeedlingExperimentTxtExporter.php` | 查詢正式資料、套用終止規則並輸出 UTF-8 Tab 分隔檔 |
| 下載提示元件 | `resources/views/components/seedling-experiment/download-note.blade.php` | 顯示下載頁共用注意事項 |

## 測試對照

- 輸入與驗證：`SeedlingExperimentEntryValidationTest`、`SeedlingExperimentEntryNoteTest`、`GreenhouseExperimentEntryTest`
- 歷史整理：`Phase1RawStatusNormalizerTest`、`SeedlingExperimentSpreadsheetImporterTest`
- 資料匯入大表：`Phase2FormalDataImporterSourceTest`、`GreenhouseFormalDataImporterSourceTest`
- 紀錄紙：`SeedlingExperimentRecordPaperTest`
- 下載：`SeedlingExperimentTxtExporterTest`

## Migration 與部署

- 小苗實驗的 migration 檔案統一放在 Laravel 的 `database/migrations`。
- migration 類別內以 `fs_seedling_exp` connection 操作小苗實驗資料庫；Laravel 的執行紀錄仍統一保存在主資料庫的 `migrations` 表。
- 本機與主機均使用一般的 `php artisan migrate`，不可使用 `php artisan migrate --database=fs_seedling_exp`；後者會在研究資料庫另建 migration ledger，造成中央紀錄誤判。
- 歷史資料匯入與人工整理不是 migration。Migration 只負責資料表結構及必要的一次性結構資料調整；資料內容重建依[歷史資料匯入整理](historical-data-import.md)執行。

## 維護原則

- 操作或資料判讀變動：更新對應的頁籤文件。
- Route、類別、Blade、Service、資料表或共用元件變動：同步更新本文件。
- 共用輸入或檢視元件變動：同步核對地被實驗第二期與溫室實驗，並執行相關測試。
- 不因兩項實驗共用畫面，就把 Treatment、Density、子葉或量測驗證移入通用元件。

