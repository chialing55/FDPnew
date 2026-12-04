# 公版每木輸入介面

> 文件維護日期：2026-12-04

> 分類：資料管理系統／研究工作項目／每木

## 目標

公版提供森林樣區每木雙次輸入的共同介面與操作流程，但不綁定特定資料庫、Eloquent Model、樣區編碼或額外調查項目。

第一個 consumer 為 ForestGEO／GEO-TREES。既有福山每木及壽山每木在各自重整前維持現況，之後再逐步套用公版。

新建介面使用新版 `<x-tree-entry.input>`，由每木的研究設定提供欄位、工作單位及差異。表格內部採 `<x-data-entry.handsontable>` 與共用 `DataEntryGrid`，由 session、guard 及工作單位導覽處理未儲存狀態；不複製 GEO-TREES 舊版表格程式。各研究的實際採用狀態另記於技術維護文件。

新版版面對齊 GEO-TREES：標題、說明連結與輸入者／日期置頂，樣方選擇及前後樣方導覽與小區方格並排，小區區塊以直線分隔；小區導覽放在下方輸入卡片內。小區格數由研究設定提供，窄螢幕允許選擇區換列。所有樣方與小區切換皆經過未儲存檢查。

新版特殊修改亦沿用 GEO-TREES 的便條紙圖示、`tree-entry.special-modification` 視窗與 `TreeEntryGrid` 單列表格。由 `DataEntryGrid.save` 強制先送主表一般儲存，後端成功後才派送 `tree-entry-special-open`；特殊修改以研究 profile 定義欄位，另走後端驗證與 JSON 儲存，結果由 `tree-entry-special-save-result` 回饋。既有 GEO-TREES 事件仍保留，不改其儲存規則。

## 共用範圍

- 第一次、第二次資料輸入。
- 輸入標題、輸入者、輸入日期及注意事項連結。
- 樣區選擇及上一頁、下一頁。
- 小樣區選擇。
- 每木 Handsontable。
- 新增樹與漏資料樹。
- 特殊修改。
- 物種清單次分頁（選配，依研究決定是否提供）。
- 儲存結果及輸入完成狀態。

資料輸入次層依[工作項目規範](../../../interface-specs/workspace.md#資料輸入第二層)排列。「物種清單」位於植株位置輸入後，由各研究的 entryNavItems 選配接入共用導覽；使用相同權限與目前頁面標示。尚未實作時可套 standard／single-card 占位版型，不查名錄、不開放編輯，也不自動將新增植株名稱加入正式名錄。

## 三層結構

```text
基礎公版
└── 福山系每木公版
    ├── 福山每木
    └── GEO-TREES
```

### 基礎公版

負責 Handsontable、分頁、異動標示、批次驗證流程、transaction、錯誤呈現及輸入失敗時保留使用者尚未儲存的資料。正式欄位與驗證規則統一記錄於[每木資料輸入與驗證規格](validation.md)。

### 福山系每木公版

福山每木與 GEO-TREES 共用的 profile。這一層不包含福山每木的樹蕨轉換，也不包含 GEO-TREES 的鎖定列。

### 各調查版本

- 福山每木、GEO-TREES 與壽山分別提供自己的欄位、資料來源與例外設定。
- 哈盆溪另設研究 profile；僅主幹填 Status、2×2 小區及前次 DBH 來源均在研究層指定，不放入基礎公版預設值。
- 各調查的正式差異以[每木資料輸入與驗證規格](validation.md)為準。

## 儲存失敗時保留輸入

儲存採「整批驗證、全部通過後才寫入」：

1. 前端送出目前頁面的資料，但不先清除 Handsontable。
2. 後端完成所有列的正規化及驗證，不在驗證途中更新資料庫。
3. 任一列失敗時回傳列索引、欄位及訊息；前端標示錯誤格並保留整頁輸入。
4. 全部通過後才在 transaction 內一次更新。
5. 寫入成功後才由後端資料重新整理表格。

## 模組自行提供

- `record1`、`record2` Model。
- 背景資料 Model。
- 樣區選擇模式及可選範圍。
- 小樣區的行列數與順序。
- Handsontable 欄位設定。
- 物種名錄來源。
- 輸入檢查規則及例外條件。
- 是否顯示環境、地被、掃描檔或進度等額外區塊。
- 儲存與刪除路由。

## 樣區選擇模式

### 座標樣區

適用於福山每木、GEO-TREES 及壽山 1.05 ha。模組提供 `qxOptions`、`qyOptions`、目前選取值及 Livewire action。

### 命名樣區

適用於壽山 10m 森林觀測樣區。模組提供樣區代碼清單、目前選取值及 Livewire action。

## Blade 元件

```text
resources/views/components/tree-entry/
├── shell.blade.php
├── coordinate-selector.blade.php
├── named-plot-selector.blade.php
├── subquadrat-selector.blade.php
└── panel.blade.php
```

- `shell`：輸入頁共同外框與 metadata。
- `coordinate-selector`：`qx-qy` 樣區選擇。
- `named-plot-selector`：A1、B-F-01 等命名樣區選擇。
- `subquadrat-selector`：可配置行列數的小樣區格。
- `panel`：每木、環境、地被及新增資料等可插拔區塊。
- `input`：新版每木輸入頁，提供公版頁首、樣區選擇、可配置的小區格、前後小區導覽及上下儲存按鈕。工作單位切換使用 `WorkUnitNavigator`，表格只依研究提供的欄位白名單呈現。

新版表格事件使用 `data-entry-grid-data`、`data-entry-save-result`，以 containerId 區分表格；既有事件保留相容。`tree-entry-input.js` 為每木 adapter，僅依傳入的研究設定提供動態唯讀欄位；不判斷站點名稱。分頁為選配，單一小區能完整展開時不建立內部分頁。

啟用分頁時由研究傳 pagination.enabled、pageSize、recordKey、hideWhenSinglePage，input 的 pageSize 也須一致，超過上限才顯示導覽。哈盆溪為每頁 30 筆、recordKey=stemid；其他研究預設 recordKey=id，不寫死每木識別。切換工作單位可傳 resetPage=true 回第一頁，儲存成功則留原頁；未儲存時阻擋換頁。分頁只切換顯示，儲存與特殊修改前的主表儲存都提交整個工作單位，錯誤依全體列索引或 recordKey 跳至所在頁，不漏驗其他頁。

## 新版輸入的操作與資料契約

1. migration 只建立研究工作表結構；是否另有初始化名單按鈕，由研究定義。不得在下載、進頁或一般儲存時偷偷建立或重建名單。
2. 各次輸入獨立讀寫；初始化可使用同一背景快照，但不能把第一次已輸入內容複製至第二次。
3. 選單未選定時顯示 qx、qy；研究可提供 suggestedStartingPoint 提示第一筆未輸入的小區，不自動跳轉。
4. 由研究提供 qxOptions、qyOptions、目前座標與 selected；共用 input 支援座標樣方。命名樣區目前使用既有 named-plot-selector，不宣稱新版 input 已支援所有命名模式。
5. subquadratColumns／Rows 只控制方格尺寸；實際順序、首尾邊界、是否跨樣方或保留空小區，由研究 adapter 回傳 previousUnit／nextUnit、previousQuadrat／nextQuadrat。不從「有資料列」推定所有可選小區。
6. 切換均使用 TreeEntryInput.navigate → WorkUnitNavigator → 未儲存 guard → 後端 action；不能用直接 wire:model 或繞過 guard 的連結取代。
7. 表格載入由後端 dispatch data-entry-grid-data，包含 containerId、records、columns、behavior；可附研究旗標與選配分頁。欄位只從白名單產生，系統管理欄位不因資料庫新增欄位而自動出現。
8. 一般儲存送目前工作單位資料至 saveRows。後端依資料庫重新確認識別、範圍、前次數值、可寫欄位與版本，不信任瀏覽器傳入的背景。
9. 後端透過 data-entry-save-result 回傳 ok、status、message、errors，成功再附權威 rows。errors 使用 row／field／message；失敗不重載或清除草稿，成功才同步版本與已存資料。

目前新版公版預設整批驗證、全部通過才寫入；研究有逐筆或部分成功流程時，須另定義與測試，不可只複製舊頁提示。日期空白是否略過、最小 DBH、前次值、主分枝相依與完成操作均由正式研究規則決定。

### 已落地元件與研究責任

| 層次 | 共用責任 | 可調整內容 |
| --- | --- | --- |
| Blade input／data-entry.handsontable | 頁首、座標選單、方格、導覽、表格與上下儲存 | 標題、連結、metadata、格數、reminders／feedback slots |
| DataEntryGrid、session、guard | 表格生命週期、草稿、錯誤、儲存狀態與未儲存阻擋 | columns、behavior、研究旗標、選配分頁 |
| tree-entry profiles／validator | 正規化與共同跨欄驗證 | usesProfiles、合法 Status／Code、前次資料、主幹限制與例外 |
| 研究 Livewire／Service | 權限、名單、範圍、資料庫交易、版本與操作者 | connection、資料表、初始化、巡查順序、物種來源與專屬驗證 |

`mainStemStatusOnly` 是研究傳入旗標，未啟用時不能鎖住所有研究的分枝 Status。GEO-TREES 的 M／--、樹蕨或其他站點規則亦不得塞進基本公版。

## 特殊修改公版與樣區差異

### 畫面及操作

- 主表以定義中的 specialModification=true 啟用操作格；新版使用 alternote 作為讀取已存內容的欄位，readOnly=true。欄名留白、寬 50px，按鈕使用 fa-regular fa-note-sticky、aria-label，不顯示 hover 提示。
- 點擊呼叫 DataEntryGrid.save，force=true、method=saveBeforeSpecialModification，帶目標 stemid；即使主表無異動仍走正常儲存與驗證，不先開視窗，也不要求使用者手動再按主表儲存。
- 主表失敗留在主表；成功後由研究後端派送 tree-entry-special-open，包含 containerId、已儲存 record、specialModification 定義及 options。
- 共用特殊修改視窗以 wire:ignore 保留 Handsontable 狀態，單列表格只帶入已保存 JSON，未更正的欄位留白。隱藏 stemid／version 用於定位與衝突檢查。
- 視窗中的「儲存特殊修改」呼叫 saveSpecialModification；失敗標示欄位並保留草稿，成功才關閉。關閉未儲存視窗不代表內容已保存，不自動套用修改。

### 設定及後端契約

研究於 config/tree-entry.php 自己的 specialModification 設定 title、note、columns；columns 可提供 data、header、width、type、hidden、readOnly、optionSource。有 optionSource 的欄位從 options 同名清單取得 autocomplete 選項，不在共用 JS 查研究資料庫。

| 可依樣區調整 | 設定或驗證位置 |
| --- | --- |
| 位置欄位、20x／10x 名稱、5x／5y、命名區域 | 研究 specialModification.columns；後端同步驗證型態與範圍 |
| tag、b、物種、前次 POM、其他或額外欄位 | 研究欄位白名單與專屬 Service；不得只改前端就允許寫入 |
| 物種來源 | 後端 options 與同一來源驗證；GEO-TREES 為福山 site_species，哈盆溪暫用本地 splist 與 unknown |
| 鎖定資料或不開放特殊修改 | 研究 adapter 控制操作格及後端拒絕；不顯示按鈕不等於已授權 |
| 樣方範圍、牌號容量、重號、版本 | 研究後端；例如哈盆溪 10×20 樣方、2×2 小區與 100 字元 tag，不套 GEO 的範圍 |

後端只收允許修改的欄位，去除空字串／NULL，數值 0 必須保留。stemid、version、HTML、按鈕及 renderer metadata 不寫入 alternote。至少須有一項修改，位置、編號、物種、POM 須驗證，tag／b 形成現有重號時拒絕。

新版特殊修改的資料庫寫入須使用 transaction、鎖定目標並比對已開啟版本；寫入 alternote JSON 與操作者、遞增版本，成功後回傳權威 rows 同步主表。研究後端派送 data-entry-save-result 更新主表，再派 tree-entry-special-save-result（dialogId、ok、errors、message）回饋視窗。JSON 只是更正紀錄，不直接改主表背景、來源資料或另一次輸入；後續正式套用須另定流程。

GEO-TREES 已有的 geo-tree-* 事件與專屬後端仍保持相容，不能宣稱它已完成新版版本鎖定或所有新規格。公版修改時須同時檢查兩種 consumer。

## 新增植株選配

元件參數、事件契約與各研究接入方式見[每木新增植株公版](recruit.md)。文字、開啟方法與未備妥提示均可由研究提供；不在元件硬寫哈盆溪的 migration 提示。主表可用 recruitDeleteMethod 指定刪除方法，預設維持 deleteRecruit。

共用 `<x-tree-entry.recruit>` 為預設收合的 toggle 與 Handsontable 外框，可放入 input 的 recruit slot；研究提示由子 slot 提供，欄位、預設列、可選物種與驗證均由研究 adapter 提供，不在公版寫死格數、tag 格式或名錄限制。未接入的研究不顯示新增表，不變更舊版福山行為。

TreeEntryInput.toggleRecruit 呼叫研究的 openRecruit；成功後派送 tree-entry-recruit-data 才展開。新增表沿用 DataEntryGrid，可用 saveMethod 指定新增 endpoint，saveGuardGridIds 指定主表須先存；相關表格在儲存期間暫停編輯，結果後解鎖。收合及工作單位切換檢查新增 session，離站由共用 beforeunload 提示。失敗保留草稿，成功後才依研究後端提供的空列清空及更新主表。

新增後的特殊 status 標記與來源 NULL 屬研究後端，不能在通用 validator 把某個 status 全面視為免驗證；研究須明確選 new mode 與略過的前次比較。newRecordStatus 讓主表依研究提供的標記鎖定 status、將 confirm 呈現為灰底空白，並將特殊修改圖示替換為 X 刪除。接入時須提供 deleteRecruit(stemid, version)，前端先檢查主表與新增表無草稿、無儲存中並請使用者確認；後端重查研究權限、工作單位、資料庫新株身分、版本及主分枝關係，不能只信任旗標。未提供 newRecordStatus 的研究維持原特殊修改行為。哈盆溪使用 -9、10 列預備資料、小區不預填、自由輸入未列名錄物種；這些不是其他樣區的固定值。新增按鈕沿用福山的 recruit recruitbutton 樣式。

## 輸入注意事項與比對的文件分工

- 面向輸入者的注意事項使用[共同頁面格式](../../../interface-specs/data-entry-notice.md)，包含選區、日期、背景唯讀、Status／Code、DBH／POM、儲存與失敗、特殊修改及雙次比對；不可直接複製其他研究的排除或部分成功規則。
- 研究 data-entry.md 記錄實際差異與操作，technical-maintenance.md 記錄 Service、事件、交易及版本；待辦留研究 README。
- [每木資料比對公版](comparison.md)另記結果頁、核心正規化、排除與研究接入；不把「相符」寫成核准或正式資料已產生。

## 接入與回歸檢查

1. 確認來源、兩次工作表、初始化與權限；不以重傳資料或 migration 自動覆蓋已輸入內容。
2. 設定欄位與研究 profile，核對畫面、後端驗證及注意事項一致。
3. 測試固定小區邊界、空小區、前後樣方及未儲存切換阻擋。
4. 測試日期空白、跨欄錯誤、主分枝依賴、部分輸入、版本衝突及兩次互不影響。
5. 測試特殊修改主表先存、失敗不開視窗、JSON 帶回、保留 0、範圍與重號、失敗保留草稿、成功同步版本。
6. 測試其他研究不受新旗標、欄位、事件或 CSS 影響；檢視快取以網站執行帳號建立，避免 root 產生無法覆寫的檔案。

## 設計原則

- Blade 不直接查詢資料庫。
- 元件不寫死網站路徑，網址由命名路由產生後傳入。
- 元件不判斷調查規則，驗證由共用 service 與模組設定處理。
- 額外調查項目使用 slot 或獨立 panel 擴充，不在核心元件加入站點判斷。
- 不以 `site === ...` 或 `plotType === ...` 在公版內堆疊分支。

各層驗證規則與調查例外詳見[每木輸入驗證規格](validation.md)。
