# 既有資料輸入介面公版化 SOP

> 分類：資料管理系統／系統維運
> 文件責任：本文件只說明舊介面的盤點、遷移順序、清除舊路徑與驗收方式。跨研究的最終介面契約仍以 `interface-specs/` 為準；單一研究的實際設定、目前進度及待辦寫入該研究的 `technical-maintenance.md`。

## 文件更新原則

- 遷移方法或共通驗收順序改變：更新本文件。
- 共用頁面或 Handsontable 契約改變：更新對應 `interface-specs/`，本文件只調整引用。
- 單一研究完成一頁、採用特定 adapter 或設定實際 `pageSize`：更新研究 `technical-maintenance.md`，不寫回公版規範。
- 種子雨章節是已執行的遷移案例，不是其他研究的功能需求或預設值。

本文件用於調整仍可運作、但尚未符合現行資料輸入與 Handsontable 規範的既有工作項目。目標是逐頁遷移，不以一次重寫整個研究為前提，也不得為了版型一致改變研究資料邏輯。

新增工作項目依[新增研究工作項目 SOP](adding-research-workspace.md)直接建立標準結構；既有工作項目才使用本文件。共通操作原則依[資料輸入與修改介面規範](../interface-specs/data-editing.md)，表格技術契約依[Handsontable 規範](../interface-specs/handsontable.md)。

## 一、遷移原則

1. 一次只處理一個頁面與一條可驗證流程；完成、測試並記錄後再進下一頁。
2. 先盤點再修改；既有 route、資料表、研究驗證、完成條件與權限不得由版面需求推定或改寫。
3. 共用行為放全站公版；同一研究多頁共用的行為放研究 adapter；只有單頁需要的行為留在該頁。
4. 可運作的舊頁不因其他研究改版而被連帶修改；只有進入本次範圍的頁面才遷移。
5. 新舊流程不可長期混用同一責任。例如 draft 已接新版分頁後，頁碼與上一頁／下一頁也要遷移，不再同時使用舊 `pages()`。
6. 每一步保留回歸測試；沒有實際資料可測時，至少補邊界與程式結構測試，並在研究文件列出待實測項目。

## 二、修改前盤點

每個頁面先建立盤點表：

| 類別 | 必查內容 |
| --- | --- |
| 頁面入口 | route、權限、layout、Livewire／controller |
| CSS | layout 載入順序、全域 selector、研究 CSS、頁面專屬 class、行內 style，以及與公版同用途或會覆蓋公版的規則 |
| 工作模式 | 新增、續傳、正式修改、特殊修改、刪除、完成 |
| 表格 | Handsontable 版本、建立函式、欄位、欄寬、列高、hidden 欄 |
| 資料範圍 | 完整名單、目前工作單位、目前頁、空白新增頁 |
| 分頁 | 是否啟用、研究 `pageSize`、資料載入方式、頁碼保存位置 |
| 儲存 | API／Livewire、payload、transaction、回傳格式、partial 語意 |
| 正式修改 | 穩定 record key、修改紀錄、版本欄及多人同時修改的衝突處理 |
| 錯誤 | 前端驗證、後端錯誤、錯誤欄、跨頁定位 |
| 狀態 | dirty、saving、未儲存換頁／換區／離頁防護 |
| 研究差異 | 自動帶值、特殊值、排序、固定名單、新增列、完成條件 |
| 舊依賴 | 全域變數、研究名稱 selector、行內 style、舊 callback |

盤點時須區分「目前功能正確但結構較舊」與「已存在的功能錯誤」。兩者分開記錄，避免重構時誤以為既有錯誤是研究需求。

## 三、建議遷移順序

### 3.1 固定頁面外框

- 改用資料管理系統 workspace layout 與置中內容公版。
- 頁首使用 `x-workspace-page-header`；主表卡片使用標準 `text_box` 結構。
- 操作說明使用 `x-data-entry.note`；表格外框使用 `x-data-entry.handsontable`。
- 移除只負責排版的研究 class、舊 `.right` 外框及重複行內寬度。
- 此階段不改欄位、儲存與研究規則。

#### 3.1.1 收斂舊 CSS

- 逐一列出本頁實際載入的全域 CSS、研究 CSS、頁面 `<style>`、行內 style 與 JavaScript 寫入的 style；不能只檢查 Blade 上的 class 名稱。
- 將外框、內容寬度、標題、卡片、note、grid、表單欄寬、導覽、回饋及 Handsontable 尺寸對照至 `public/css/data-management/` 公版；同用途不得保留研究名稱 class。
- 使用瀏覽器 computed style 核對最終來源，特別檢查載入順序較後或 selector specificity 較高的舊規則，避免頁面看似套用公版、實際仍被 `style.css` 或研究 CSS 覆蓋。
- 研究 CSS 只保留確實屬研究內容或互動的差異，例如物種狀態、研究欄位提示及研究專屬 renderer；單純版面與元件外觀不算研究差異。
- 若舊 selector 仍被尚未遷移的其他頁面使用，本頁先停止引用並在研究維護文件登記；確認所有使用者皆完成遷移後才刪除規則，避免連帶改壞未納入範圍的舊頁。
- 若舊全域 selector 會干擾公版但暫時不能刪除，應由公版在明確的新元件根 class 內重設；不得在每個研究 CSS 重複補 override。

### 3.2 建立 Handsontable session

- 每個 container 只有一個 instance；重建前 destroy。
- 不可只用 container id 或研究 adapter map 判斷 instance 存在；須以共用 session 的 `isCurrent()` 核對 `rootElement` 是否仍是 Livewire render 後的目前 DOM 節點。
- 接入 `HandsontableEntrySession`，統一 dirty、saving、錯誤與離頁提示。
- 移除研究自行維護的修改色彩、inline style 或 changed set，改由 session 的 `editedCellClass()` 統一套用 `.handsontable-edited-cell`。
- 綠色異動標示以公版 baseline 判定：空白新輸入不標色，既有已儲存值被修改才標色；不得自行在 `afterChange` 對所有輸入上色。
- 欄位改為白名單設定；識別欄與系統欄唯讀。
- 欄寬、row header、列高及表格總寬改用共用 layout 計算。

### 3.3 分離工作單位與顯示分頁

- 換 Plot、樣區、census 等需重新載入資料者使用 `WorkUnitNavigator`。
- 同一工作單位內只切換顯示範圍者使用 `HandsontablePaginationDraft`。
- 研究 adapter 明確提供 `enabled` 與 `pageSize`；共用元件不得內建研究數字。
- 不分頁的研究只使用 session，不建立假的頁次狀態。
- 遷移新版分頁後，移除該頁對舊 `.prev/.next` attribute、`processDataTable()`、`pages()`、`handlePagination()` 的依賴。

### 3.4 收斂儲存生命週期

- 全站只以 `DataEntrySaveState` 管理按鈕 disabled、saving 與共用訊息出口。
- 研究 adapter 負責收集資料、呼叫 API／Livewire、判讀 `partial`、更新 draft 與處理研究錯誤。
- 儲存、新增與刪除 API 至少回傳 `ok`、`status`、`message`、`errors`；需要更新表格時附完整最新資料。
- 完整 draft 與批次列一律使用 JSON request；盤點並移除以表單編碼送出大量巢狀資料的舊路徑，避免 `max_input_vars` 截斷。
- 後端資料覆蓋 draft 統一使用 `HandsontableEntrySession.applyServerRows()`，不得先同步舊 viewport 再覆蓋後端結果。
- 驗證失敗且尚未保存的資料不得被重新載入清除。
- 將舊 `button[name=datasave...]`、`save-name` 及研究名稱 selector 改為公版 `data-data-entry-save="{gridId}"`；同一 grid 的上下按鈕必須同時綁定。
- Grid id 改為 `{research}-{purpose}-{work-unit}-grid`，分頁、dirty guard、錯誤定位、回饋與儲存 adapter 均使用同一 id；不得在各段程式重複拼接不同舊 id。
- 總筆數以 `{gridId}-total` 定點更新，移除本頁的 `.totalnum` 全域 selector；不可連帶修改尚未遷移的其他研究。

### 3.5 抽出研究內部公版

同一研究有兩個以上頁面使用相同行為時建立研究 adapter；不要把研究規則放進全站 Handsontable 公版。

例如種子雨：

- `public/js/seeds/data-grid.js`：種子欄位、欄寬、新增列、`checknote` 與表格掛載。
- `public/js/seeds/save-adapter.js`：種子各輸入頁共同的 `partial`、後端資料同步與錯誤定位。
- 各頁只提供 route、payload、排序與頁面特有動作。

小苗實驗的 A／D／G、每木的固定名單與特殊修改，都應各自留在研究公版，不進入上述種子 adapter。

### 3.6 清除舊路徑

- 確認新路徑已覆蓋所有入口後，才移除舊函式、selector 與檔案。
- 刪除 CSS 前以全文搜尋確認沒有 Blade、元件、JavaScript 動態 class 或其他未遷移頁面仍在使用；不能因目前頁面未使用就直接移除共用舊規則。
- 不為了拆檔一次建立大量空模組；只搬已獨立、有使用者且有測試的能力。
- 研究 JavaScript 建議放入 `public/js/<research>/`；共用檔案留在 `public/js/`。

## 四、種子雨遷移範例

種子雨依下列順序完成，可作為其他舊工作項目的參考，但不可直接複製其研究規則：

1. 先固定資料輸入頁外框、標題、note、表格卡片及上下儲存操作。
2. 將一般輸入、正式資料修改及 UNKNOWN 正式資料接入同一 `SeedsDataGrid`。
3. 將欄寬、列高、總寬、dirty、錯誤定位及未儲存防護接入 Handsontable 公版。
4. 將儲存後端回傳改為標準欄位，修正舊 draft 覆蓋後端 `checknote` 與刪除結果的問題。
5. 建立最小的全站 `DataEntrySaveState`；種子專屬 `partial` 語意留在 `SeedsSaveAdapter`。
6. 將空白新增、一般儲存、正式資料新增／修改接入同一種子儲存 adapter。
7. 搬移已獨立模組至 `public/js/seeds/`，暫不一次拆完舊 `seeds.js`。
8. 將種子雨從舊 `processDataTable()` 分頁完整遷移至 `HandsontablePaginationDraft`，由研究設定 `pageSize = 29`。
9. 文件記錄已完成範圍與仍待逐頁處理項目。

本例的重要判斷：`checknote` 是種子研究語意，不是全站公版；29 是種子設定，不是共用分頁預設；後端權威資料不可被舊 viewport 覆蓋，則是所有 Handsontable 都必須遵守的技術規則。

## 五、每頁驗收清單

- [ ] 頁面外框、標題、note、卡片及表格寬度符合介面規範。
- [ ] 已盤點本頁所有 CSS 來源與載入順序；版面及元件外觀使用公版，沒有研究 class、行內 style 或舊全域 selector 覆蓋同一責任。
- [ ] 暫時不能刪除的舊 CSS 已確認本頁不再引用，並在研究維護文件記錄其剩餘使用者與後續移除條件。
- [ ] 初始未進入輸入狀態時主表確實隱藏。
- [ ] 欄位白名單、唯讀欄、欄寬、35px 列高及 row header 正確。
- [ ] 上下儲存按鈕操作同一份資料且 saving 狀態同步。
- [ ] Grid id 符合語意命名，儲存只使用 `data-data-entry-save`，頁面無 `save-name`、動態儲存 `name` 或全域 `.totalnum`。
- [ ] dirty 時不能換頁、換工作單位或改排序。
- [ ] 儲存失敗不清除輸入；成功後使用後端最新資料更新 draft。
- [ ] 超過1000個欄位值的大批次仍以JSON完整送達，後端不會因 `max_input_vars` 截斷資料。
- [ ] `success`、`partial`、`error`、`noop` 文字與樣式正確。
- [ ] 後端錯誤能定位到第一個錯誤儲存格，跨頁時會切到正確頁。
- [ ] 無分頁、剛好一頁、第一筆超過一頁及最後一頁皆正確。
- [ ] 切到另一工作單位再返回已開啟過的工作單位，Handsontable 會在目前 DOM 節點重建並正常顯示。
- [ ] 新增後定位、刪除最後一筆後頁碼收斂正確。
- [ ] 研究專屬自動帶值、排序、特殊值及完成條件未被改變。
- [ ] 寫入、修改、刪除及完成端點均有伺服器端權限檢查。
- [ ] 正式資料修改以穩定 record key 更新並保留稽核；若有多人同時操作風險，版本衝突不會靜默覆蓋。
- [ ] 相關 PHP／JavaScript 語法、單元測試及 `git diff --check` 通過。
- [ ] 研究維運文件與更新記錄已補充完成範圍及待辦。

## 六、停止條件

下列任一情況出現時，停止擴大修改並回到盤點：

- 無法確認舊欄位或狀態的研究意義。
- 同一頁存在兩套互相衝突的正式資料來源。
- 需要改資料表、完成條件或權限，已超出介面遷移範圍。
- 缺少可驗證的測試資料，且修改會影響既有正式資料。
- 尚未完成目前頁驗收，卻準備同時拆分其他頁面。
