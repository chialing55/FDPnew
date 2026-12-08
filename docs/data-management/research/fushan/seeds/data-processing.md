# 福山種子雨資料處理

> 文件維護日期：2026-12-08

資料處理目前只有管理員限定的「資料修改」。一般資料輸入處理 `record1`，本頁則直接新增、更新或刪除 `fulldata` 正式資料，兩者不可混用。

## 資料修改

1. 選擇要處理的 census。
2. 系統載入該 census 的 `fulldata`，可修改既有列或使用表格下方空白列新增資料。
3. 儲存時再次執行與一般輸入相同的 `FsSeedsCheck` 驗證。
4. 修改完成後，以資料檢視或下載檔核對 census、Trap、csp、code 及數量欄位。

- 一般資料輸入、正式資料修改及 UNKNOWN 正式資料使用 `public/js/seeds/data-grid.js` 原生 Handsontable 共用元件；欄位型別、選單、修改提示及儲存錯誤顯示一致。
- 正式資料修改每頁至少顯示 29 列；不足的列以空白輸入列補足，純空白列儲存時會略過。
- 正式資料更新、插入與刪除 API 均會再次驗證管理員身分。
- 儲存與刪除皆使用種子共用儲存生命週期：操作期間停用按鈕、套用後端最新完整資料、更新 dirty 狀態並定位錯誤。表格有其他未儲存修改時會阻止刪除，避免刪除後重新載入正式資料而覆蓋草稿。
- 新增已知物種時由 `splist` 補入 sp 與 identified；無法對應時 identified 為 N。
- 若新增實際資料到原本只有 `nothing` 的 Trap，系統會刪除該 census／Trap 的 `nothing` 紀錄。
- 若刪除某 census／Trap 的最後一筆實際資料，僅有效收集網會補回 `nothing` 紀錄；Trap 042 不補。

## UNKNOWN 資料整理

- UNKNOWN 清單管理名稱、描述及照片；名稱不得重複。
- 照片可記錄 code、census 或時間、檔名、說明與拍攝者。
- 管理員可從指定 UNKNOWN 進入其 `fulldata` 資料列，修改、增加或刪除資料。
- 新增 UNKNOWN 正式資料時 census 不得空白。
- 修改種類後仍須核對 sp、identified、物種名錄及 UNKNOWN 照片／描述是否需要同步整理。

詳細的結案匯入流程見[匯入正式大表](data-import.md)；此處的資料修改是已結案正式資料的管理操作。

## 異動紀錄與回復限制

- 正式資料修改入口對 `fulldata` 的 insert、update、delete 會寫入 `fixlog`，包含類型、census、簡要描述、操作者與時間。
- update 的描述記錄有變動欄位的舊值與新值；delete 目前只保存 Trap、csp 與 code 摘要。
- `fixlog` 尚不是完整版本表，也沒有自動回復介面；大量修改前仍須備份受影響 census。
- 修改日期衍生欄位、物種代碼或研究成果使用的分類規則後，應同步核對檢視、下載及研究圖表。
