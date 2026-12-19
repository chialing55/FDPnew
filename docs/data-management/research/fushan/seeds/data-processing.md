# 福山種子雨資料處理

> 文件維護日期：2026-12-18

資料處理包含管理員限定的「資料修改」與「名錄管理」。一般資料輸入處理 `record1`，資料修改則直接新增、更新或刪除 `fulldata` 正式資料，兩者不可混用。

## 資料修改

1. 選擇要處理的 census。
2. 系統載入該 census 的 `fulldata`，可修改既有列或使用表格下方空白列新增資料。
3. 儲存時再次執行與一般輸入相同的 `FsSeedsCheck` 驗證。
4. 修改完成後，以資料檢視或下載檔核對 census、Trap、csp、code 及數量欄位。

- 一般資料輸入、正式資料修改及 UNKNOWN 正式資料使用 `public/js/seeds/data-grid.js` 原生 Handsontable 共用元件；欄位型別、選單、修改提示及儲存錯誤顯示一致。
- 同一 census 的 Trap、種類 csp 與類別 code 不可重複。新增列或改變這些欄位的列，若儲存後會與既有列或同次送出的其他列重複，整批不儲存並標示重複列，表格內容保留供修正。歷史上已重複的列，在不改變上述組合時仍可修改其他欄位、改成不重複的組合或刪除。UNKNOWN 正式資料修改適用相同規則。
- 正式資料修改每頁至少顯示 29 列；不足的列以空白輸入列補足，純空白列儲存時會略過。
- 正式資料更新、插入與刪除 API 均會再次驗證管理員身分。
- 儲存與刪除皆使用種子共用儲存生命週期：操作期間停用按鈕、套用後端最新完整資料、更新 dirty 狀態並定位錯誤。表格有其他未儲存修改時會阻止刪除，避免刪除後重新載入正式資料而覆蓋草稿。
- 新增已知物種時由 `splist` 補入 sp 與 identified。種類欄可輸入不在名錄的種類，照常儲存，但 sp 為空、identified 為 N，研究成果會略過；儲存後跳出提醒列出這些種類，請拍照並到[名錄管理](#名錄管理)新增。UNKNOWN 正式資料修改相同。
- 若新增實際資料到原本只有 `nothing` 的 Trap，系統會刪除該 census／Trap 的 `nothing` 紀錄。
- 若刪除某 census／Trap 的最後一筆實際資料，僅有效收集網會補回 `nothing` 紀錄；Trap 042 不補。

## 名錄管理

維護 `splist` 種類名錄，限管理員。欄位定義見[資料字典](data-dictionary.md#splist)。

### 名錄列表

- 列出 `splist` 全部種類：一般種類依 sp 排序，UNK 開頭的種類及 `nothing` 排在最後。
- 以 sp 對應 `plant_catalog.site_species`（site = fushan）的 spcode，顯示 tai2_code（`site_species.code`），以及由 `taiwan_checklist` 取得的科名、中名與學名；對應不到時顯示「－」。
- 「資料筆數」顯示該種類在 `fulldata` 的筆數；沒有正式資料時顯示「無」，才提供刪除。`record1` 最後會匯入 `fulldata`，不列入刪除判斷。
- 可依關鍵字（種類、sp、tai2_code、科名、中名、學名）、已鑑定、種子大小、結果高度及植物名錄對應狀態篩選。

### 不在名錄的種類

- 列出 `fulldata` 或 `record1` 已使用、但不在名錄的種類（不含空白與 `nothing`），並顯示兩表筆數。名錄名稱包含 `splist.csp` 與植物名錄覆寫後的 csp。
- 可由清單直接「新增到名錄」，中名預填為資料中的種類名稱；或回到資料修改更正種類。
- 管理員在種子雨工作區的待辦事項會顯示「種子雨名錄有新種類」及種類數，連到本頁。

### 新增與編輯

- 新增與編輯以對話框開在畫面上。
- 新增：先填中名（不可與既有 csp 重複），即時以 `taiwan_checklist.chname` 比對，顯示科名與學名（同名多列時優先 active）；查無時顯示「台灣物種名錄中未收錄」。中名寫法與台灣物種名錄不同時也會查無。
- sp：福山名錄（`site_species`，site = fushan）已有此中名時直接使用其 spcode；沒有時手動填寫，sp 不可與既有 splist 重複，也不可是福山名錄中其他中名的 spcode。結果高度預設 A。
- 新增後回填 `fulldata` 中同一 csp 的 sp 與 identified（依新增時設定），並依 census 寫入 `fixlog`。
- 編輯：只可修改已鑑定（Y／N）、種子大小（B／S）及結果高度（A／B／未設定）。歷史值 `NA` 可保留，但不可新設。csp 與 sp 是 `fulldata`、`record1` 的對應鍵，不在此修改。編輯不回寫既有正式資料：已鑑定只影響之後新增的正式資料，種子大小影響之後的 seeds／viability 驗證。
- 新增、修改時寫入 `updated_id` 與 `updated_at`；`splist` 本身的異動不寫入 `fixlog`。
- 本頁不寫入 `plant_catalog`。`species_research_links` 的種子雨連結由植物名錄維護的同步功能依 `fulldata.sp` 產生，回填 sp 後須再同步才會建立連結。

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
