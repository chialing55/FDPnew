# 每木資料比對公版

> 文件維護日期：2026-12-04

適用於每木的兩次獨立輸入，沿用 GEO-TREES 的缺漏與差異檢查流程。公版只負責比對與顯示，不選擇正確值、不改輸入資料、不核准或匯入正式資料。通用原則見[雙次資料輸入與比對](../double-entry-comparison.md)。

## 操作流程

1. 先建立同一調查批次的兩份輸入名單，依同一份紙本各自輸入並儲存。
2. 到資料比對頁按「開始比對」，檢查全部可輸入資料，不限目前輸入頁選定的小區。
3. 日期未填或只有一份名單存在時列為缺漏；雙方已有日期時逐項比較指定欄位。
4. 依結果的樣方、小樣區與 stemid，回第一次或第二次輸入核對紙本、修正並儲存。
5. 重新比對更新結果。無差異僅代表本次雙次輸入相符，後續仍依研究流程處理。

## 頁面公版

共用 Blade：`resources/views/components/tree-entry/comparison.blade.php`，使用方式為 `<x-tree-entry.comparison>`。GEO-TREES 與哈盆溪已共用此版型；各研究保留自己的 Livewire adapter 與資料來源。

頁面結構依序為：

1. standard 置中外框、頁面標題。
2. 卡片外 workspace-note，說明唯讀比對及回原輸入頁修正。
3. 比對操作卡片：狀態、開始比對按鈕、處理中提示。
4. 執行成功後顯示結果卡片：可輸入筆數、差異項數、結果表與前後頁。

結果表欄位固定為「樣方、小樣區、stemid、項目、第一次輸入、第二次輸入、結果」，長備註與 JSON 使用文字換行、共用 data-table-wrap，不建立研究專屬表格 CSS。所有資料經 Blade escaping，不把 JSON 或備註當 HTML。

| 元件參數／slot | 用途 |
| --- | --- |
| title、statusNote | 研究標題及實際狀態 |
| hasCompared | 是否已有有效結果；尚未執行、失敗或失效不得顯示「相符」 |
| eligible、differenceCount | 可輸入 stem 數、缺漏或差異的「項數」；同一 stem 可有多項 |
| rows | 目前頁結果，每列含 qx、qy、sqx、sqy、stemid、field、first、second、message |
| page、lastPage | 當前頁及總頁數 |
| summary slot | 研究可替換統計摘要，例如 GEO-TREES 的 M／-- 排除筆數 |

Livewire adapter 須提供 `compare`、`previousPage`、`nextPage` 三個 action。元件不自行查資料庫，不綁定 connection、資料表、研究名稱或排除規則。

## 共用比對核心

`App\Support\TreeEntry\TreeEntryComparator::compare(firstRows, secondRows, columns, lockedStemids)`：

- `firstRows`、`secondRows` 為各研究已查出的資料陣列；來源須具唯一且穩定的 stemid。同名顯示文字及資料列順序不作配對依據。
- `columns` 為「資料欄位 => 顯示名稱」，由 `config/tree-entry.php` 的研究 `compareColumns` 提供。系統 id、版本、操作者、時間戳及不可編輯背景不列入。
- `show != 1` 不參與；可傳入研究專屬鎖定 stem 清單。未提供時不排除任何 stem，不能把 GEO-TREES 排除規則放進公版。
- stemid 使用兩份資料的聯集，只存在一邊也會列出；排序依數值 qx、qy、sqx、sqy 與 stemid 字串，與輸入小區巡查順序分開。
- NULL、空白日期、0000-00-00 均視為未輸入。兩邊都未填日期時分別列兩項缺漏，不因其他值相同而視為完成；缺日期時不再逐欄列出差異。
- 雙方有日期才依 columns 比較。文字去除首尾空白，NULL 視同空字串；數值以六位小數正規化，因此 10 與 10.00 相同。
- 合法 JSON 遞迴排列物件鍵再比較；只消除鍵順序差異，不消除實際內容、型態或陣列順序差異。特殊修改須列入 alternote，不能只比較主表。
- 回傳 eligible 與 differences，不執行資料庫寫入，也不將更正 JSON 自動套用背景。

可選第五個參數 additionalColumnsByStemid 由研究 adapter 提供「stemid => 額外比較欄位」。用於新增植株的位置與物種也是人工輸入、不能視為固定背景的情況；公版不自行用 status 或研究名稱判斷新株。沒有提供時完全保留既有比對規則。哈盆溪任一側 status=-9 時，依 newCompareColumns 追加 qx、qy、sqx、sqy、tag、branch、csp，既有植株不追加。

## 各研究的調整位置

| 項目 | 研究 adapter 責任 |
| --- | --- |
| 批次及來源 | 指定兩份工作資料、connection 與本期資料範圍；先確認同一批次 |
| 配對及完成條件 | 現有每木核心使用 stemid 與日期；其他識別或完成條件須另確認，不能只換欄名假裝支援 |
| 比對欄位 | 設定 compareColumns；新增輸入欄位時一併確認是否比對 |
| 排除條件 | 後端取得鎖定名單，傳入核心，並在 summary 說明；不信任瀏覽器傳入的排除值 |
| 權限 | 進頁及每次 action 均須通過研究 scope；不可只依前端隱藏按鈕 |
| 分頁與結果快照 | 後端保存完整結果，前端只取當頁；重新比對必須更新快照 |
| 失敗處理 | 缺表、缺名單、查詢錯誤、結果失效均顯示提示，不建立表、不初始化名單、不修改輸入 |

哈盆溪每頁 100 項，完整結果存目前 session 的隨機專屬鍵；結果鍵及頁數等狀態使用 Livewire Locked。重新執行時移除本元件舊結果；session 結果失效須重新比對。GEO-TREES 維持既有結果保存與鎖定資料 resolver，這次只共用頁面。

結果是執行當時的查詢，不會隨輸入即時更新，也不鎖住其他人的輸入作業；有人持續修改時，待儲存後重新比對再核對結果。

## 現有研究差異

| 研究 | 比對欄位 | 排除 |
| --- | --- | --- |
| GEO-TREES | date、status、code、dbh、pom、note、confirm、alternote | show=1，排除後端 resolver 判定的 M、-- |
| 哈盆溪 | 同上；既有背景／dbh99 不比對，新增植株另比對位置、tag、b、csp | show=1，不套用 M、-- 或 9.5 cm 門檻 |

## 接入與驗證清單

1. 先在研究文件記錄批次、配對、完成條件、欄位、排除與相符後下一步。
2. 建立研究 Livewire adapter，使用既有唯讀查詢及共用核心，再套 comparison 元件。
3. 確認缺表／空表提示、單邊名單、雙邊漏日期、單欄差異、數值格式、JSON 鍵序與內容差異。
4. 確認鎖定排除、長文字 escaping、分頁邊界、重比對與結果失效。
5. 比對前後輸入內容與版本不得變更；權限不足時不可呼叫 actions。

相關實作：`TreeEntryComparator`、`Hapen\TreeCompare`、`Fushan\GeoTreeSurveyCompare`。輸入與特殊修改公版見[公版每木輸入介面](shared-entry-interface.md)。
