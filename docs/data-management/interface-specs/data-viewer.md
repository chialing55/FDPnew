# 資料檢視介面規範

> 分類：資料管理系統／介面規範

本文件定義後台工作項目的資料檢視格式與基本功能。新增資料檢視時，應先沿用本規範與既有共用元件，再依資料集增加必要欄位。

## 一、頁面結構

1. 資料檢視置於工作項目的「資料檢視」主活頁，內容外框使用 `.workspace-content-body workspace-content-body--table-width`。
2. 不另外顯示「資料檢視」頁面主標題；目前資料集名稱由卡片內摘要標題表達。資料檢視卡片代表目前資料集，資料集名稱不移至外層頁首，見[頁面標題與卡片標題](workspace.md#頁面標題與卡片標題)。
3. 同一工作項目包含多個資料集時，在內容卡片上方使用 `.dataviewer-tabs` 與 `.dataviewer-tab` 頁籤切換；切換後只查詢目前資料集。
4. 主要內容使用一張 `.text_box.workspace-grid-panel--table-width`；卡片依資料表自然寬度收合並水平置中，最大不超過頁面內容區，不得為了滿版而拉開表格。卡片內依序放資料集頁籤、摘要、操作說明、分頁及資料表。
5. 摘要使用共用 `dataviewer-summary`，以 `h2` 顯示「資料集名稱＋資料檢視」，並在獨立摘要列列出最新調查年月及目前篩選結果總筆數。
6. 表格上方顯示分頁控制；每頁預設 50 筆。
7. 資料表外層一律使用 `.data-table-wrap`，只有表格超寬時水平捲動，頁籤、摘要與分頁不跟著捲動。
8. 無資料或篩選後無結果時，在表格內顯示明確的空資料訊息，不隱藏整個表格。

## 二、共通功能

- 分頁：上一頁、下一頁、指定頁碼、目前頁數與總頁數。
- 篩選：選項型欄位使用下拉選單；文字識別碼採前綴查詢；物種採包含查詢；數值欄位提供 `>`、`≧`、`=`、`≦`、`<`。
- 排序：只開放程式白名單內的欄位，避免直接接受任意 SQL 欄名。再次點擊同一欄位時切換升冪／降冪。
- 資料集切換：切換時清除上一資料集的篩選、頁碼與排序狀態，避免條件誤套。
- 調查批次辨識：跨調查年月時以較粗的上框線分隔。
- 載入回饋：Livewire 查詢期間顯示既有 loading spinner。

## 三、欄位與顯示原則

1. 表格原則上顯示正式資料表內容；若工作項目需要檢視暫存資料，應在該工作項目的文件中另行說明。
2. 日期欄位依調查方式顯示調查期及實際調查日期。
3. `NULL` 顯示空白，不自行轉成其他數值或狀態。
4. 長文字欄（例如備註）保留足夠寬度；整張表格超過畫面時由內容區水平捲動，不壓縮到無法閱讀。
5. 欄位多且欄名長的資料表，在表格加上 `.dataviewer-table--vertical-headings`，中文欄名外層加上 `.dataviewer-heading--vertical`（一字一行）、英文欄名加上 `.dataviewer-heading--rotated`（旋轉直排），以縮小的直排欄名減少欄寬；`X1`、`DBH` 等短代碼與備註維持橫排。
6. 欄位名稱以使用者熟悉的調查表名稱為主，資料庫欄位只在工作項目的文件中對照。

## 四、共用元件

目前共用的 Blade partial：

- `livewire.partials.dataviewer-summary`：標題、最新調查期、筆數。
- `livewire.partials.dataviewer-pagination`：分頁控制。
- `livewire.partials.dataviewer-sortable-heading`：排序欄位標題與方向指示。
- `livewire.partials.dataviewer-styles`：資料檢視表格共通排序按鈕樣式。
- `livewire.partials.select-filter`：下拉選項篩選。
- `livewire.partials.datalist-filter`：可輸入文字的建議清單篩選。
- `livewire.partials.numeric-filter`：比較運算子與數值篩選；欄位多的資料表可傳入 `'stacked' => true`，改為上下兩排以縮小欄寬。

新版資料檢視分頁使用 `<x-data-table.livewire-pagination>`，與一般 Controller 清單的 `<x-data-table.pagination>` 共用 `.data-table-pagination` 外觀。小苗實驗與死亡率資料檢視已完成套用；小苗調查仍使用舊 `livewire.partials.dataviewer-pagination`，待逐頁驗收時遷移，不得以此次新增元件為由連帶修改尚未排程的頁面。

資料表的 join、欄位與業務規則仍放在各自 Livewire Component；只有可跨工作項目穩定共用的畫面行為才抽成 partial，避免形成包含大量條件判斷的單一元件。

固定外框範例：

```blade
<div class="workspace-content-body workspace-content-body--table-width">
    <section class="text_box workspace-grid-panel--table-width">
        <div class="dataviewer-tabs">
            <button class="dataviewer-tab is-active">資料集</button>
        </div>
        @include('livewire.partials.dataviewer-summary', [/* ... */])
        @include('livewire.partials.dataviewer-pagination')

        <div class="data-table-wrap">
            <table class="tablesorter dataviewer-table">
                {{-- thead 與 tbody --}}
            </table>
        </div>
    </section>
</div>
```

## 五、新工作項目檢查清單

- 使用正式資料來源，並限定工作項目／資料集 scope。
- count、資料列及篩選選項都使用相同 scope。
- 排序欄位採白名單。
- 大量資料使用資料庫分頁，不一次載入全部資料。
- 篩選或切換資料集後回到第 1 頁。
- `NULL`、空資料及載入中狀態均有一致呈現。
- 頁面是否使用 `.workspace-content-body--table-width`，且沒有重複的外層「資料檢視」主標題。
- 主要 `.text_box` 是否加上 `.workspace-grid-panel--table-width`，能依表格寬度收合且置中。
- 資料集名稱、最新調查期與結果筆數是否放在卡片內摘要。
- 資料表是否由 `.data-table-wrap` 單獨包覆，沒有讓整張卡片負責水平捲動。
- 優先沿用上述 partial；新增通用行為時同步更新本文件。
