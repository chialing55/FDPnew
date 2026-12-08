# 福山種子雨資料檢視

> 文件維護日期：2026-12-08

資料檢視包含物種名錄、資料檢視、歷年資料檢視與 UNKNOWN。現有歷年資料頁是跨年度彙整查詢，不是逐列呈現單次 census 的正式資料表。

## 物種名錄

物種名錄提供種子雨使用的種類名稱與相關植物資訊。輸入下拉選項由既有 `fulldata.csp` 使用頻率與植物名錄服務合併產生；新增或更名物種時須核對 `splist`、植物名錄與歷史正式資料。

後台導覽的物種名錄入口由 `public/js/seeds.js` 開啟公開 `/splist` 頁面，因此不另設 `admin.fushan.seeds.*` 後台 route。

## 資料檢視

- 使用資料檢視共用版型、摘要、排序及每頁 50 筆的資料庫分頁。
- census 選單只載入具有正式資料的期次及日期；預設選擇最新 census，不載入所有 census 的資料列。
- 資料、筆數及篩選均限定所選 census；切換期次會清除篩選、排序並回到第 1 頁。
- 唯讀顯示 census、trap、sp、csp、code、count、seeds、viability、fragments、sex、identified、identifier、note，包含 nothing 與 UNKNOWN，NULL 顯示空白。
- 可篩選 Trap、種類（包含）、Code、identified（Y／N 下拉選單，預設 all）與四個數量欄位；數值篩選排除 NA、空白等非數值內容。排序欄位使用白名單。

### 程式對照

- 入口：`admin.fushan.seeds.dataviewer` → `SeedsController::dataviewer()` → `pages/fushan/seeds_census_dataviewer.blade.php`。
- 查詢與狀態：`App\Http\Livewire\Fushan\SeedsCensusDataviewer`；介面：`livewire/fushan/seeds-census-dataviewer.blade.php`。
- `mount()` 只取得期次與日期清單，預設最新期次；`loadData()` 的筆數及資料列查詢均限定 census，使用 offset／limit 每頁 50 筆。
- `identified` 透過共用 `select-filter` 提供 Y／N，預設 all；後端以 Y／N 白名單套用等值篩選。`search()` 回到第 1 頁，`changeCensus()` 清除篩選與排序。
- 共用摘要、排序標題與 `<x-data-table.livewire-pagination>` 負責顯示；研究資料查詢留在此 Livewire component。

## 歷年資料檢視

頁面外框依[資料檢視介面規範](../../../interface-specs/data-viewer.md)使用 `workspace-content-body--table-width` 與 `workspace-grid-panel--table-width`，資料集名稱及目前結果筆數放在共用摘要，既有彙整表格由 `.data-table-wrap` 單獨處理水平捲動。目前只統一外框結構；表格欄位、表頭篩選、彙整邏輯及資料列點擊行為維持原有實作。

- 資料來源為 `fulldata` join `dateinfo`。
- 可依 year、month、Trap、csp 文字及 Code 篩選。
- 顯示欄位為 year、month、Trap、csp 及該組合曾收到的類型。
- 選擇「所有資料」時，year、month 或 Trap 會以 `-` 彙整；頁面將相同條件的 Code 合併顯示。
- identified = Y 的種類可連到植物資訊；未鑑定資料可轉往 UNKNOWN 查閱。

此頁不顯示 count、seeds、viability、fragments、sex、identifier、note 等逐列正式欄位。管理員可在「資料修改」依 census 查看正式資料；一般使用者可在新增的「資料檢視」次分頁依 census 查看上述正式欄位。

## UNKNOWN

- UNKNOWN 首頁沿用資料管理工作區的 `workspace-content-body--standard`、共用頁首、`.workspace-note` 與 `.text_box`，不另外建立只供單一工作項目使用的全站公版。`UNKNOWN` 與目前結果筆數放在列表卡片外；卡片內不重複標題，直接由種類篩選開始。
- 頁首使用說明一律使用 `.workspace-note` 與粗體 `ul > li`，說明種類篩選、照片瀏覽及管理員操作。
- 各 UNKNOWN 以固定欄位的橫向列表呈現，不使用寬度隨照片數量改變的獨立卡片。每列顯示名稱、描述、最多三張縮圖、照片總數及可用操作；窄螢幕改為單欄排列。
- 超過三張的照片不繼續展開在列表中，但仍包含在該 UNKNOWN 的 Fancybox 圖片群組，可由縮圖開啟後逐張瀏覽。
- 描述與照片編輯器是種子雨專屬功能，保留在研究 CSS 與 Livewire component，不抽成共用介面元件；未來其他工作項目也出現待鑑定照片目錄時再評估共用化。
- UNKNOWN 首頁顯示未知種類名稱、描述與照片。
- 一般使用者只能查閱名稱、描述與照片；UNKNOWN、描述、照片及正式資料列的新增、修改、刪除均限管理員，介面與後端方法都必須檢查管理員權限。管理按鈕統一顯示「編輯說明／照片」。
- 指定 UNKNOWN 的資料頁直接處理符合 `csp` 或 `sp` 的 `fulldata` 列，不是獨立的副本。
- 指定 UNKNOWN 的資料檢視／更新頁使用 `workspace-content-body--table-width`、共用頁首與 `workspace-grid-panel--table-width`，頁面標題及返回操作放在卡片外；正式資料卡片內使用共用 `<x-data-entry.note>` 黃色操作提醒及 `<x-data-entry.handsontable>`。表格上、下方各有一顆相同的儲存按鈕，分頁工具列由元件的 `toolbar` slot 提供。
- UNKNOWN 表格沿用 `SeedsDataGrid` 的種子欄位、驗證、29 筆分頁及正式資料儲存流程；共用 Blade 元件只統一外框與操作位置，不改變研究規則。表格總寬與 row header 寬度、列高均使用和小苗實驗相同的 `HandsontableEntryLayout` 計算；種子只保留各欄位的專屬寬度。
- 完成鑑定後應保留可追溯的名稱、照片與正式資料異動紀錄。
