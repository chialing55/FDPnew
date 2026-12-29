# 福山死亡率調查程式維護對照

> 文件維護日期：2026-11-20

本文件供程式維護使用，集中記錄死亡率調查各頁面的 route、控制程式、畫面、資料來源及共用元件。使用者操作與資料判讀仍以各功能文件為準。

## 共用頁面架構

| 功能 | 程式位置 | 說明 |
| --- | --- | --- |
| Route | `routes/web_admin_legacy.php` 的 `admin/fushan/mortality` 群組 | 套用 `scope:fushan,mortality`；資料處理另加 `admin`，正式資料下載沿用工作項目 scope |
| 工作項目 Layout | `resources/views/layouts/mortality.blade.php` | 決定第一層、第二層選單及目前頁籤 |
| 導覽共用元件 | `resources/views/components/workspace-navigation.blade.php` | Layout 以 `x-workspace-navigation` 產生主導覽及次導覽 |
| 主要 Controller | `app/Http/Controllers/Fushan/MortalityController.php` | 頁面入口、輸入表建立、資料匯入大表、資料修改占位頁、下載及資料處理 |

## 資料輸入

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面入口 | `MortalityController::entry()` | 取得使用者、輸入次別及輸入表狀態 |
| 頁面 Blade | `resources/views/pages/fushan/mortality_entry.blade.php` | 顯示輸入表未建立提示並掛載 Livewire |
| Livewire | `app/Http/Livewire/Fushan/MortalityShowentry.php` | map 導覽、資料載入、調查團隊、備註、驗證及儲存 |
| Livewire Blade | `resources/views/livewire/fushan/mortality-showentry.blade.php` | 輸入畫面、Handsontable 欄位、前端驗證、分頁、draft 與錯誤標示 |
| 工作資料 | `fs_mortality.record1`、`record2` | 第一次與第二次輸入 |

死亡率輸入頁使用專案統一的 Handsontable 程式庫，並應遵循[Handsontable 資料輸入介面規範](../../../interface-specs/handsontable.md)，但目前**尚未使用** `resources/views/components/data-entry/handsontable.blade.php` 與 `public/js/data-entry-grid.js`。其 Handsontable 建立與事件處理仍內嵌在死亡率 Livewire Blade；日後若改用共用元件，須同步測試 map 切換、前端 draft、備註編輯、調查團隊及錯誤定位。

## 資料比對

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| 頁面入口 | `MortalityController::compare()` | 掛載比對頁 |
| 頁面 Blade | `resources/views/pages/fushan/mortality_compare.blade.php` | 掛載 Livewire |
| Livewire | `app/Http/Livewire/Fushan/MortalityCompare.php` | 檢查輸入完成狀態、正規化並比對兩份資料 |
| Livewire Blade | `resources/views/livewire/fushan/mortality-compare.blade.php` | 啟動比對及顯示差異 |

流程依[雙次資料輸入與比對共用規格](../../shared/double-entry-comparison.md)，實際比對欄位及完成條件仍由死亡率 Livewire 決定；目前不是跨工作項目共用的比對程式元件。

## 資料檢視

| 層次 | 程式位置 | 責任 |
| --- | --- | --- |
| Route | `admin.fushan.mortality.dataviewer` | 一般具死亡率工作項目權限者可使用 |
| 頁面入口 | `MortalityController::dataviewer()` | 傳入 site、project 與 user |
| 頁面 Blade | `resources/views/pages/fushan/mortality_dataviewer.blade.php` | 掛載 Livewire |
| Livewire | `app/Http/Livewire/Fushan/MortalityDataviewer.php` | 查詢、join、篩選選項、數值條件及資料庫分頁 |
| Livewire Blade | `resources/views/livewire/fushan/mortality-dataviewer.blade.php` | 篩選列及結果表格 |
| 正式資料 | `census_records`、`censuses`、`census_record_comments`、`comment_options` | 調查、年度及備註 |
| 外部對照 | 福山每木 `base`、植物名錄 `site_species` | 樣區位置、物種代碼及中文名 |

已使用的共用資料檢視 partial：

- `livewire.partials.dataviewer-summary`、`livewire.partials.dataviewer-sortable-heading`、`livewire.partials.dataviewer-styles`
- `<x-data-table.livewire-pagination>`
- `livewire.partials.select-filter`
- `livewire.partials.datalist-filter`
- `livewire.partials.numeric-filter`

排序欄位白名單為 `MortalityDataviewer::SORT_COLUMNS`；預設依 map 升冪，同值再依樣區座標、census 與 `stemid`。共用行為見[資料檢視介面規範](../../../interface-specs/data-viewer.md)。

## 資料匯入大表與資料修改

| 功能 | Route／方法 | 畫面與責任 |
| --- | --- | --- |
| 資料匯入大表 | `admin.fushan.mortality.import`／`MortalityController::import()` | `mortality_import.blade.php` 掛載 `MortalityImport`，檢查並將 `record1` 寫入正式表 |
| 資料修改（待做） | `admin.fushan.mortality.modify`／`MortalityController::modify()` | `mortality_modify.blade.php`；目前只有管理員限定的待做提示，不提供寫入操作 |

兩個 route 均套用 `admin` middleware。資料修改功能完成前，不得在占位頁加入未記錄的直接 SQL 操作。

## 資料下載

| Route／方法 | 輸出 | 主要來源 |
| --- | --- | --- |
| `MortalityController::download()` | 下載入口頁 | 檢查正式表是否有資料，並計算最早至最晚調查年度 |
| `MortalityController::downloadCensusRecords()` | `mortality_census_records.txt` | `census_records`、`censuses`、備註相關表 |
| `MortalityController::downloadTreeIndividuals()` | `mortality_tree_individuals.txt` | `tree_individuals`、福山每木 `base`、植物名錄 |
| `MortalityController::streamTxt()` | UTF-8 BOM、tab 分隔串流 | 共用於死亡率下載方法的內部 helper |

下載頁 Blade 為 `resources/views/pages/fushan/mortality_download.blade.php`。下載頁及兩個正式資料下載 route 沿用 `scope:fushan,mortality`；資料採 `chunkById(1000)` 串流輸出。`downloadLatestCensusRecords()` 是資料處理流程下載最新 census 的另一個管理員功能，不等同資料下載頁提供的全期調查資料，因此仍維持管理員限定。

## 維護原則

- 操作方式、資料意義或欄位變動：更新對應的 `data-entry.md`、`data-viewer.md` 或 `data-download.md`。
- Route、類別、Blade、資料表或共用元件變動：同步更新本文件。
- 共用介面行為變動：先更新 `docs/data-management/interface-specs` 的相應規格，再核對所有採用頁面。
- 不可因共用外觀或套件相同，就推定業務驗證或資料查詢也已共用。

