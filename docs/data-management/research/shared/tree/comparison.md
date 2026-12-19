# 每木資料比對公版

> 文件維護日期：2026-12-09

適用於每木的兩次獨立輸入，沿用 GEO-TREES 的缺漏與差異檢查流程。公版只負責比對與顯示，不選擇正確值、不改輸入資料、不核准或匯入正式資料。通用原則見[雙次資料輸入與比對](../double-entry-comparison.md)。

## 操作流程

1. 先建立同一調查批次的兩份輸入名單，依同一份紙本各自輸入並儲存。
2. 到資料比對頁按「開始比對」，檢查全部可輸入資料，不限目前輸入頁選定的小區。
3. 先依公版檢查兩次參與比對資料的日期，任一次未填即停止，直接在「比對結果」顯示未完成原因，不彈出視窗；日期通過後才逐項比較指定欄位，單邊缺少紀錄仍列為缺資料。
4. 依結果的樣方、小樣區與 stemid，回第一次或第二次輸入核對紙本、修正並儲存。
5. 重新比對更新結果。無差異僅代表本次雙次輸入相符，後續仍依研究流程處理。

## 頁面公版

共用 Blade：`resources/views/components/data-entry/comparison.blade.php`，使用方式為 `<x-data-entry.comparison>`。GEO-TREES、哈盆溪與小苗共用此版型；每木由 `config/data-comparison.php` 的 tree.displayColumns 指定樣方、小樣區與 stemid，研究仍保留自己的 Livewire adapter 與資料來源。舊 `<x-tree-entry.comparison>` 僅保留參數相容轉接，目前沒有頁面使用，是否棄用待確認（見 [README 待辦](README.md#待辦事項)）。

頁面結構依序為：

1. 初始以 narrow 置中外框（最大 900px）顯示頁面標題；有差異表格時標題、note 及所有卡片一同展為 standard（最大 1100px）。未完成及全部相符、沒有表格時維持窄版。
2. 卡片外 workspace-note，說明唯讀比對及回原輸入頁修正。
3. 比對操作卡片：狀態、開始比對按鈕、處理中提示。
4. 執行成功後顯示結果卡片：可輸入筆數、差異項數、結果表與前後頁。

每木設定的結果表欄位為「樣方、小樣區、stemid、項目、第一次輸入、第二次輸入、結果」，長備註與 JSON 使用文字換行、共用 data-table-wrap，不建立研究專屬表格 CSS。所有資料經 Blade escaping，不把 JSON 或備註當 HTML。

| 元件參數／slot | 用途 |
| --- | --- |
| title、statusNote | 研究標題及實際狀態 |
| hasCompared | 是否已有有效結果；尚未執行、失敗或失效不得顯示「相符」 |
| eligible、differenceCount | 可輸入 stem 數、缺漏或差異的「項數」；同一 stem 可有多項 |
| rows | 目前頁結果，每列含 qx、qy、sqx、sqy、stemid、field、first、second、message |
| page、lastPage | 當前頁及總頁數 |
| summary slot | 研究可替換統計摘要，例如 GEO-TREES 的 M／-- 排除筆數 |

Livewire adapter 須提供 `compare`、`previousPage`、`nextPage` 與共用 trait 的 `downloadExcel` action。元件不自行查資料庫，不綁定 connection、資料表、研究名稱或排除規則。

## 共用比對核心

`App\Support\TreeEntry\TreeEntryComparator::compare(firstRows, secondRows, columns, lockedStemids, additionalColumnsByStemid)` 保留每木呼叫契約，先處理 show／locked 排除，再交由跨研究 `EntryComparator` 執行。配對、比較與顯示的可設定契約見[雙次資料輸入與比對共用規格](../double-entry-comparison.md#跨工作項目比對核心)。

每木 adapter 規則：

- `firstRows`、`secondRows` 為各研究已查出的資料陣列；來源須具唯一且穩定的 stemid。同名顯示文字及資料列順序不作配對依據。
- `columns` 為「資料欄位 => 顯示名稱」，由 `config/tree-entry.php` 的研究 `compareColumns` 提供。系統 id、版本、操作者、時間戳及不可編輯背景不列入。
- `show != 1` 不參與；可傳入研究專屬鎖定 stem 清單。未提供時不排除任何 stem，不能把 GEO-TREES 排除規則放進公版。
- 空白／重複 stemid 由共用核心列出錯誤，不再跳過或覆蓋。stemid 使用兩份資料的聯集，只存在一邊也會列出；排序依數值 qx、qy、sqx、sqy 與 stemid 字串，與輸入小區巡查順序分開。
- 日期前置檢查先執行唯讀查詢，不先載入完整比較資料；GEO-TREES 只分批取缺日期候選的 stemid 並檢查 M／--，找到可輸入缺漏即停止。
- NULL、空白日期、0000-00-00 均由跨研究核心的日期前置檢查阻擋；結果卡片指出第一次、第二次或兩次尚未完成，清除舊結果，不顯示日期缺漏的差異表。GEO-TREES 的 M／-- 與各研究 show 排除先處理，排除列不要求補日期。
- 雙方有日期才依 columns 比較。文字去除首尾空白，NULL 視同空字串；數值以六位小數正規化，因此 10 與 10.00 相同。
- 合法 JSON 遞迴排列物件鍵再比較；只消除鍵順序差異，不消除實際內容、型態或陣列順序差異。特殊修改須列入 alternote，不能只比較主表。
- 回傳 eligible 與 differences，不執行資料庫寫入，也不將更正 JSON 自動套用背景。

可選第五個參數 additionalColumnsByStemid 由研究 adapter 提供「stemid => 額外比較欄位」。用於新增植株的位置與物種也是人工輸入、不能視為固定背景的情況；公版不自行用 status 或研究名稱判斷新株。沒有提供時完全保留既有比對規則。哈盆溪任一側 status=-9 時，依 newCompareColumns 追加 qx、qy、sqx、sqy、tag、branch、csp，既有植株不追加。

## 各研究的調整位置

| 項目 | 研究 adapter 責任 |
| --- | --- |
| 批次及來源 | 指定兩份工作資料、connection 與本期資料範圍；先確認同一批次 |
| 配對及完成條件 | 每木設定使用 stemid 與日期；其他研究由自己的設定指定配對欄位及完成判定 |
| 比對欄位 | 設定 compareColumns；新增輸入欄位時一併確認是否比對 |
| 排除條件 | 後端取得鎖定名單，傳入核心，並在 summary 說明；不信任瀏覽器傳入的排除值 |
| 權限 | 進頁及每次 action 均須通過研究 scope；不可只依前端隱藏按鈕 |
| 分頁與結果快照 | 後端保存完整結果，前端只取當頁；重新比對必須更新快照 |
| 失敗處理 | 缺表、缺名單、查詢錯誤、結果失效均顯示提示，不建立表、不初始化名單、不修改輸入 |

哈盆溪每頁 100 項，完整結果存目前 session 的隨機專屬鍵；結果鍵及頁數等狀態使用 Livewire Locked。重新執行時移除本元件舊結果；session 結果失效須重新比對。兩研究均套用 `DownloadsComparisonExcel`，以 tree.displayColumns 匯出完整差異快照的 Excel，不限當頁；不提供比對 PDF。權限、無結果及過期檢查由共用 trait 處理，匯出格式依[共用規格](../double-entry-comparison.md#共用-excel-匯出)。GEO-TREES 亦鎖定結果狀態並在每次 action 重查 scope、處理失敗及過期；其資料來源與鎖定資料 resolver 維持研究專屬。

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
