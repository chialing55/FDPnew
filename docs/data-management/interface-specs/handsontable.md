# Handsontable 資料輸入介面規範

> 分類：資料管理系統／介面規範
> 適用範圍：新建的 Handsontable 資料輸入介面，以及日後進行重構的既有介面

本文件規範 Handsontable 表格介面的共同行為，分為兩個層次：使用者操作規範包含選取、鍵盤移動、編輯、複製貼上、儲存、離開提示與錯誤修正；技術實作規範包含 instance、欄位設定、表格尺寸、draft、dirty、錯誤儲存格及 Livewire 生命週期。

整個頁面的標題、卡片、note、工作流程、權限、儲存交易與完成調查，統一依[資料輸入與修改介面規範](data-editing.md)。研究欄位、狀態意義與特殊驗證則記錄在各研究文件；共用表格不得寫入特定研究的 A／D／G、DBH、種子類別等規則。

本文件只定義跨研究共用的 Handsontable 契約，不記錄單一研究的改造進度、實際分頁數或 adapter 名稱。新項目依[新增研究工作項目 SOP](../operations/adding-research-workspace.md)實作；舊項目依[既有資料輸入介面公版化 SOP](../operations/migrating-existing-data-entry.md)遷移；各研究的實際設定與完成度記錄在該研究的 `technical-maintenance.md`。

## 一、版本與載入方式

- 專案內統一使用 Handsontable `12.3.3`。
- JavaScript 與 CSS 由 `public/js/handsontable/dist` 載入。
- 現有頁面使用 `non-commercial-and-evaluation` license key。
- 新功能不得另外載入其他 Handsontable 版本。
- 同一頁面不得重複載入 Handsontable 核心程式或樣式。

## 二、新介面的標準架構

新介面採下列分工：

```text
研究設定／Livewire Component
    欄位、選項、工作範圍、資料與導覽順序
                    ↓
共用 Handsontable JavaScript
    instance、分頁、draft、異動狀態、錯誤定位
                    ↓
Livewire 儲存方法
                    ↓
研究專屬 Save Service
    依流程規範處理正式驗證與資料寫入
```

共用 JavaScript 必須依功能選配，不得把所有行為綁在一個大型元件：

```text
HandsontableEntrySession（所有可儲存表格）
├── HandsontableUnsavedGuard（所有分頁與工作單位切換必經）
└── 研究 adapter（欄位、儲存語意與結果處理）

選配元件
├── HandsontablePaginationDraft（只有需要表格內分頁時接入）
├── WorkUnitNavigator（切換樣區、census 或調查分組時接入）
└── HandsontableSpecialModification（只有特殊修改流程時接入）
```

研究依實際需求選配分頁、工作單位導覽與特殊修改；未使用的功能不得為了統一介面而接入。實際的啟用狀態與參數由研究設定提供並記錄在研究技術維護文件。

### 2.1 研究層

研究專屬 Component、設定或 Service 負責：

- 定義欄位、標題、型別、選項與唯讀狀態。
- 查詢本次允許輸入的資料範圍。
- 提供 Plot／樣區或其他工作單位的導覽順序。
- 定義研究專屬的必填、數值範圍與欄位關聯。
- 判斷正式資料如何新增或更新。
- 記錄操作者、輸入時間及研究需要的批次資訊。

### 2.2 共用表格層

共用元件只處理所有研究一致的介面行為：

- 建立、取得及銷毀 Handsontable instance。
- 保存跨頁的完整 draft。
- 分頁與切換工作單位。
- 顯示異動、驗證及儲存狀態。
- 人工修改的儲存格統一由 session 以最後一次後端載入／儲存成功資料作為 baseline，並套用 `.handsontable-edited-cell`。只有原本已有儲存值、且目前值不同於 baseline 時顯示綠色粗體；空白新輸入及其儲存前反覆修改不標色，改回 baseline 原值即取消。儲存成功套回後端權威資料後清除，儲存失敗則保留。此顯示規則不得影響 dirty 與未儲存防護，新輸入仍屬未儲存異動。
- 正式資料修改頁可選配 `saved_cells`，由 session 套用 `.handsontable-saved-cell` 顯示本次已成功寫入的欄位（藍色粗體）。一般資料輸入不得啟用此狀態；它不是歷史異動標記，也不得以 `updated_at` 推測。
- 將後端錯誤定位到資料頁、資料列及儲存格。
- 儲存失敗時保留使用者輸入。
- 防止重複送出。

共用程式不得以研究名稱、`plotType`、`tableType` 或頁面全域 `cellfunction()` 判斷業務流程。

### 2.3 後端整合邊界

共用表格負責送出完整 draft 並接收結構化結果，不負責決定權限、transaction、完成條件或正式資料寫入方式。這些流程依 [資料輸入與修改介面規範](data-editing.md)及各研究文件實作。前端驗證只協助輸入，不能作為資料正確性的唯一依據。

## 三、共用 Blade 元件

共用資料輸入元件目前位於：

- `resources/views/components/data-entry/handsontable.blade.php`
- `resources/views/components/data-entry/pagination-navigation.blade.php`
- `resources/views/components/data-entry/special-modification.blade.php`
- `public/js/data-entry-grid.js`
- `public/js/handsontable-entry-session.js`
- `public/js/handsontable-unsaved-guard.js`
- `public/js/handsontable-entry-pagination.js`
- `public/js/handsontable-work-unit-navigator.js`
- `public/js/handsontable-special-modification.js`
- `public/css/data-management/data-entry.css`

共用元件至少提供：

- 表格上方與下方的操作回饋。
- 使用 `wire:ignore` 的 Handsontable container。
- Handsontable 上方與下方各一個相同的儲存按鈕，並共用儲存中停用狀態。
- 第一筆錯誤的提示與定位操作。
- 預設完整展開目前工作範圍的資料列。
- 只有研究資料量確實過大時，才選配資料總筆數、頁碼、每頁筆數及上下頁功能。

`<x-data-entry.handsontable>` 是共用 Blade 外框。儲存按鈕固定以 `data-data-entry-save="{gridId}"` 連結表格，不提供 `save-name`、動態 `name` 或研究名稱 selector 相容模式。研究 adapter 只根據 grid id 綁定 endpoint、payload、驗證與回傳處理；不可複製共用 Blade 結構。`toolbar` slot 只放共用分頁、排序或研究必要操作。

元件根節點以 `data-entry-grid` 提供表格 scope，上下回饋區以 `data-entry-feedback="save"` 標示。共用 session 或研究 adapter 應在目前 scope 內尋找儲存按鈕與回饋區，不得依賴 `.seedstable`、`.seedssavenote` 等研究名稱 selector。

Grid id 是公開的元件關聯鍵，格式統一為 `{research}-{purpose}-{work-unit}-grid`，須在當頁唯一、可預測且在 Livewire 重新 render 後保持相同語意。不得再使用 `datatable123`、`hot` 等無語意名稱。總筆數節點固定為 `{gridId}-total`，只能由該 grid scope 更新，不得以全域 `.totalnum` 同時改寫多張表。

`<x-data-entry.pagination-navigation>` 是表格分頁的共用導覽外框；頁面不得自行拼接頁碼、上一頁與下一頁。按鈕綁定、固定佔位、邊界停用、dirty guard 及頁次狀態由 `HandsontablePaginationDraft.bindNavigation()` 統一處理；研究 adapter 只能提供頁碼說明文字與顯示資料的 callback。表格下方需要第二組分頁時，於 `<x-data-entry.handsontable>` 的 `bottomToolbar` slot 放 `<x-data-entry.pagination-navigation suffix="-bottom">`；`bindNavigation()` 會自動同步 `{id}-previous-bottom` 等元素。

研究頁面可在共用元件外增加日期、調查批次、Plot 導覽或說明文字，但不可複製整份共用表格程式再個別修改。

`<x-data-entry.special-modification>` 只提供特殊修改對話框的共用外框；開啟與關閉由 `HandsontableSpecialModification` 接管。特殊欄位、觸發條件、是否先儲存主表、驗證及寫入仍由研究 adapter 處理。沒有特殊修改的頁面不渲染該元件。 `variant="fields"` 提供欄位／值修改表單版型，使用米白圓角視窗、行內提示與右上「X」關閉鈕（可用 `close-label` 自訂），不加黃色 note 或分隔線。表單內容使用 `.data-entry-special-fields` 及其 `__row`、`__remove`、`__add`、`__actions` 類別；研究 adapter 只提供欄位、值及操作。預設 variant 保持原有外框，既有工作項目可另排遷移。

特殊修改操作按鈕使用 `HandsontableSpecialModification.createButton(onClick, options)`：便條圖示 `fa-regular fa-note-sticky`、可存取標籤「特殊修改」，樣式由 `.data-entry-special-button` 定義。主表操作欄使用 `.data-entry-special-cell`，保持唯讀灰底 `#eee`、灰字 `#999`；格內修改內容使用 80% 字級及一般字重，不套用一般資料儲存後的藍色粗體標記，按鈕維持原尺寸；自訂 renderer 須先呼叫 Handsontable 的標準 renderer，再放入按鈕，保留唯讀、選取與錯誤狀態。`options.title` 可說明儲存前置動作，`options.disabled` 用於處理中鎖定。研究端提供開啟、儲存與驗證邏輯，不另做同用途按鈕樣式。

Handsontable 上方的操作說明統一使用 `resources/views/components/data-entry/note.blade.php`（`<x-data-entry.note>`）。外觀只由 `public/css/data-management/data-entry.css` 的 `.data-entry-note` 定義；各研究只提供條列內容，不使用 `simplenote`、行內樣式或研究 CSS 重做相同說明框。

### 3.1 表格顯示

輸入與修改頁面的標題、樣站導覽、note、內容卡片及按鈕格式統一依 [資料輸入與修改介面規範](data-editing.md)；本節只定義 Handsontable 本身的顯示方式。

Handsontable 顯示規格：

- 頁面使用工作區共用的 `.workspace-content-panel`、`<x-data-entry.note>`、`.workspace-grid-section`、`.workspace-grid-toolbar`、`.workspace-grid-viewport` 與 `.workspace-grid-actions`；不得在研究樣式中另建同用途結構。
- Handsontable 掛載節點內不得放置按鈕、提示或其他 HTML；元件初始化可能清空掛載節點。
- 每個 Handsontable 的上方與下方都放置相同儲存操作；兩顆按鈕送出同一份 draft，儲存期間同步停用，且不得使用重複 HTML id。
- 一般資料列高度由 `HandsontableEntryLayout.rowHeight` 統一設為 35px。研究 CSS 不得再對 `.htCore tbody td/th` 設定另一套高度或 `box-sizing`，避免 row header overlay 與主表列線錯位。
- 新版表格根節點必須使用 `.handsontable-expanded-grid`；公版會將資料格與 row header 的垂直 padding 統一為 0。不得只對 `td` 增加上下 padding，否則即使 `rowHeights` 相同，master 與 row-header overlay 仍會產生位移。
- 新版表格的資料格、唯讀格及 row header 統一使用 `vertical-align: middle`，文字在35px標準列高中垂直置中；研究 CSS 不得個別改回靠上或以不同 padding 模擬置中。
- 備註欄的資料儲存格統一使用公版 `.handsontable-note-cell`，字體為一般儲存格的80%；表頭維持標準字級。共用 layout 會將資料鍵為 `note` 的欄位自動標記；若研究使用其他資料鍵，欄位白名單必須加上 `isNote: true`，不得依欄位順序或顯示文字猜測。
- 遷移舊頁時必須檢查 Handsontable vendor CSS、全域 `style.css`、資料管理公版及研究 CSS 的實際載入順序與 computed style。只在 JavaScript 設定正確的 `rowHeights`、`colWidths` 或 `width` 不代表畫面已符合規範；若舊 selector 覆蓋 `td`、`th`、`.htCore`、overlay 或 viewport，仍須在公版元件範圍收斂。
- Date 欄使用 YYYY-MM-DD，標準欄寬為 120px；只有研究專屬 renderer 或內容確實需要時才在欄位設定中加寬。
- 欄寬只由研究欄位白名單提供；Handsontable `colWidths`、掛載節點寬度及表格 `width` 必須使用同一份欄寬設定計算。
- 表格總寬統一由 `HandsontableEntryLayout.tableWidth()` 計算：所有可見欄寬總和，加上 34px row header 與 1px 外框邊界；隱藏欄不得計入顯示總寬。研究元件不得各自重寫這段計算。
- 內部 id、關聯鍵或其他純技術欄位使用 `hiddenColumns.indicators: false`，避免 Handsontable 在相鄰可見欄自動增加 15px 而使總寬失準。只有使用者確實需要知道可手動展開的隱藏欄時才可啟用 indicators，且必須把 plugin 增加的寬度納入總寬計算。
- 不得用 CSS 強制拉伸 Handsontable 內部 `.htCore`、`.wtHider`、`.wtHolder` 或 overlay，以免表頭、主表及儲存格寬度不同步。
- 每個樣站資料量可以完整展開時，表格高度使用「表頭高度＋資料列數 × 35px」計算。
- 完整展開時啟用 renderAllRows，並將 viewportRowRenderingOffset 設為該工作範圍的資料列數。
- 完整展開的表格不得出現 Handsontable 內部水平或垂直捲軸；頁面本身負責一般瀏覽捲動。
- 若單一工作範圍資料量過大，確實需要分頁或固定高度，必須在研究文件說明原因、每頁筆數與 draft 保存方式，不得任意限制表格高度。
- 唯讀欄沿用系統灰底、灰字及斜體樣式；可編輯欄維持白底。

#### 下拉選單顯示與生命週期

建立 Handsontable 後呼叫 `HandsontableEntryLayout.bindDropdowns(hot)`，autocomplete 與 dropdown 的顯示問題統一由公版處理，不得在研究 adapter 重寫 overflow、選單高度或開關事件。此方法可重複呼叫而不重複綁定；不改變 source、strict、allowInvalid 或 readOnly 等研究規則。

- 共用方法加入 `.handsontable-dropdown-overflow`，由公版 CSS 解除 Handsontable 根容器對選單的裁切，並設定選單欄位 preventOverflow:horizontal，避免短表格將選單高度壓為 0。
- 編輯時檢查外層裁切容器；表格放得下時暫時開放 overflow，窄螢幕保留水平捲動並依目前列位置與選單列數預留高度，確保末列也可展開。
- 箭頭的事件順序是 afterBeginEditing → afterSelectionEnd；選單仍開啟時不可收回預留空間。提交、取消、換格、取消選取及 destroy 後還原原有行內樣式，不保留空白區域，也不變更草稿。
- 驗收須包含箭頭完整點擊、鍵盤輸入部分名稱、點選候選值、Esc、再次展開、最後一列及窄螢幕。除了確認選項資料與選單高度，也須確認清單實際可見、候選位置能命中選項；不能只用 beginEditing() 代替箭頭操作。

### 3.2 表格操作規則

下列規則是所有 Handsontable 資料輸入頁的共同操作方式；研究文件只補充欄位意義、必填條件、選項與特殊流程，不重複定義一般表格操作。

#### 選取、移動與編輯

- 單擊儲存格可選取該格；雙擊、按 `Enter` 或開始輸入文字可進入編輯。
- 方向鍵用於移動目前選取位置；`Tab` 移至下一個可操作儲存格，`Shift + Tab` 回到上一個。
- 編輯時按 `Enter` 確認目前內容，按 `Esc` 取消這一次尚未確認的編輯。
- 唯讀欄只供辨識資料，不得直接修改；即使前端顯示為唯讀，儲存時後端仍須重新核對。
- 調查名單為系統建立的固定資料列，不在表格內新增、刪除或拖曳資料列。新增個體或更正背景資料須使用該工作項目提供的專屬功能。

#### 資料列刪除按鈕

- 研究流程允許刪除的資料列，操作欄統一使用 `fa-solid fa-xmark` 叉號圖示，不使用字母 X 或「刪除」文字按鈕。沿用原介面的按鈕樣式，padding 為 5px 10px、字級 14px、行高 15px，與便條圖示按鈕一致。
- 使用 `HandsontableEntryLayout.createDeleteButton(onClick, { label, disabled })`，樣式由共用 `.data-entry-delete-button` 管理，不另建研究專屬樣式。
- `label` 提供包含資料對象的完整刪除說明，同時用於滑鼠提示與 `aria-label`；處理中以 `disabled` 鎖定。
- 共用按鈕只處理呈現與點擊；可否刪除、未儲存保護、二次確認、權限、API 及刪除後重新載入仍由研究 adapter 與後端處理。
- 刪除前檢查主表與相關新增表的未儲存／儲存中狀態，確認文字包含操作對象；送出期間鎖定按鈕，失敗顯示原因並保留草稿。
- 前端 X 不代表刪除授權。後端須核對研究權限、工作單位與可刪除條件；具有版本或關聯限制的研究，仍須核對版本並處理關聯，不得由公版按鈕繞過。成功後套用後端資料並校正分頁。

#### 日期、選項與數值

- 日期欄使用 `YYYY-MM-DD`；可由日期編輯器選取或依相同格式輸入。
- 下拉選單欄位只接受研究設定列出的選項，不以自由文字建立新選項。
- 數值欄只輸入數字及研究規則允許的特殊值；單位、範圍與小數位數由各工作項目的資料輸入驗證規範定義。
- 空白、`0`、負值及特殊代碼具有不同意義時，不得互相代用，須依各工作項目的欄位說明填寫。

#### 複製與貼上

- 可使用 `Ctrl + C`／`Ctrl + V`；macOS 使用 `Command + C`／`Command + V`。從 Excel 貼入時，資料依選取起點及原本的列、欄排列填入。
- 貼上不會解除唯讀設定，也不得用來變更系統識別欄或固定背景資料。
- 大量貼上後必須檢查資料是否落在正確列與欄；所有貼入值仍須通過與逐格輸入相同的前端及後端驗證。
- 不得以插入整列、刪除整列或改變排序的方式整理輸入資料，以免資料與固定調查名單錯位。

#### 異動、儲存與離開

- 已修改但尚未儲存的欄位使用一致的異動標示；畫面上的變色不代表資料已寫入資料庫。
- 只有按下頁面提供的「儲存」按鈕並收到成功訊息，才算完成寫入；單純切換儲存格、按 `Enter` 或離開編輯狀態不會儲存至資料庫。
- 儲存期間停用儲存按鈕，避免重複送出。儲存完成後須明確顯示成功、部分成功、無異動或失敗。
- 資料輸入頁切換表格頁次、Plot、樣區、census 或調查分組前，系統必須檢查未儲存異動；只要 dirty 就一律阻止切換，並提示先按儲存。不提供「確認後放棄變更」的捷徑（資料修改頁改用確認視窗，見[資料修改介面規格](data-editing.md)第十三節）。此提示保持使用者當前捲動位置，不自動移到表格或某筆資料；只有實際儲存驗證錯誤才進行錯誤頁次與儲存格定位。
- 重新整理、關閉頁籤或離開網站時，另由 `beforeunload` 提示負責；這不取代分頁與工作單位的強制儲存規則。
- 儲存失敗時不得清除或重新載入使用者輸入；修正後可再次儲存。

#### 錯誤修正

- 不合法的值保留在原儲存格並標示錯誤，不自動改成空白或其他值。
- 系統應顯示可理解的錯誤原因，並將游標定位到第一個錯誤儲存格；其他錯誤標記仍須保留。
- 修正錯誤後必須重新按「儲存」。欄位不再顯示錯誤，不代表尚未送出的修正已寫入資料庫。

## 四、JavaScript 行為規範

### 4.1 Instance 管理

- 每個 container id 同時間只允許一個 Handsontable instance。
- 重新載入或離開元件前必須 destroy 舊 instance。
- Livewire morph 後即使 container id 相同，也必須確認 instance 的 `rootElement` 就是目前文件中的 DOM 節點；不得只因 adapter map 中仍有相同 id 的紀錄便沿用 instance。
- 共用 session 以 `HandsontableEntrySession.isCurrent()` 判斷掛載節點是否仍有效。回到曾載入過的工作單位時，若舊節點已被替換，研究 adapter 必須清除舊紀錄並在新節點重建 instance。
- 不得把多個研究頁面的狀態放在未命名或可能互相覆蓋的全域變數。
- Livewire 重新 render 時不得清除尚未儲存的 draft。

### 4.2 Draft 與分頁

- 前端保存本次工作範圍的完整 draft，不只保存目前頁面。
- 儲存、重新排序或顯示錯誤列前，先把目前表格內容同步回 draft。
- 分頁或工作單位切換必須通過 `HandsontableUnsavedGuard`；有未儲存異動時直接阻止（資料修改頁以 `DataEntryGrid.confirmLeave()` 跳出確認視窗），不以前端 draft 可跨頁保留為由允許繼續操作。
- `WorkUnitNavigator` 負責切換後需重新載入資料的工作單位；`HandsontablePaginationDraft` 只負責同一工作單位內的顯示分頁。兩者共用同一個 guard。
- 儲存失敗不得重新向資料庫載入並覆蓋使用者輸入。
- 無分頁表格只使用 `HandsontableEntrySession`；不得為了統一 API 而強制建立頁次狀態。
- 只有實際切分顯示資料的表格才使用 `HandsontablePaginationDraft`，並在換頁、改變每頁筆數、排序及儲存前先同步目前 viewport。

### 4.3 異動與儲存狀態

- 使用者修改過的欄位應有一致且不影響閱讀的標記。
- 儲存時停用儲存按鈕，避免重複送出。
- 儲存完成後明確顯示成功、無異動或失敗。
- 儲存成功才以後端回傳的正式資料重新建立 draft。

### 4.4 錯誤呈現

- 前端驗證可立即標示欄位，但不得移除不合法的原輸入值。
- 後端錯誤必須能對應至資料列與欄位。
- 收到錯誤後，自動切換到第一個錯誤所在的頁面及儲存格。
- 同時保留其他錯誤標記，讓使用者可以逐筆修正。
- 不只顯示「儲存失敗」；必須顯示可理解的錯誤原因。

## 五、欄位設定規範

每個研究項目必須以白名單明確列出前端欄位，不得把資料庫整列直接送入瀏覽器。欄位設定可包含：

- `data`、`header`、`width`。
- `readOnly`。
- `type`：text、numeric、date、dropdown、autocomplete、checkbox。
- `source`、`strict`、`allowInvalid`。
- `dateFormat: YYYY-MM-DD`、`correctFormat: true`。
- hidden 欄位或研究專屬 renderer。

其他規則：

- 內部主鍵如需送到前端，必須隱藏且唯讀。
- Plot、個體編號及其他識別欄即使在前端唯讀，後端仍須核對。
- 日期使用 date editor 與 `YYYY-MM-DD`，後端再驗證日期是否真實存在。
- dropdown 不接受選項外的值。
- autocomplete 是否採 strict，須由研究規則明訂。
- 可允許從 Excel 貼上，但貼上資料仍須通過所有前後端驗證。
- 相依欄位的清除或自動帶入可以在前端協助處理，後端仍須驗證最後組合。

## 六、後端回傳介面

權限、驗證、transaction、更新範圍與稽核規則不在本文重複定義，依 [資料輸入與修改介面規範](data-editing.md)處理。Handsontable 元件只要求後端回傳足以更新 draft、顯示結果及定位錯誤的結構。

儲存、新增與刪除 API 的基本回傳統一為 `ok:boolean`、`status:string`、`message:string`、`errors:array`；需要重新整理 draft 或頁次時再附加 `data`、`thispage`、`inserted_ids` 等資料。研究名稱不得出現在一般回饋欄位名稱中。

Handsontable 儲存完整 draft 或批次資料時必須以 `application/json` 傳送，不得使用會把每個儲存格展開成表單變數的 `application/x-www-form-urlencoded`。批次列數與欄位數不可受 PHP `max_input_vars` 截斷；後端仍須為缺漏欄位提供明確驗證或安全預設，不得以 undefined array key 形成500錯誤。

完整回傳統一使用下列結構；舊介面可在前端 adapter 將既有欄位轉成此格式：

```json
{
  "ok": false,
  "status": "partial",
  "message": "部分儲存完成：本次新增或更新 3 筆，跳過 5 筆尚未輸入資料，錯誤 1 筆。錯誤資料已保留，請修正後再儲存。",
  "counts": {
    "saved": 3,
    "skipped": 5,
    "failed": 1
  },
  "errors": [
    {
      "row": 4,
      "recordKey": "stable-record-key",
      "field": "status",
      "code": "required",
      "message": "Status 不得空白。"
    }
  ]
}
```

`status` 只使用：

- `success`：所有已輸入資料皆儲存成功。
- `partial`：部分成功、部分錯誤。
- `error`：沒有任何資料成功，且存在錯誤。
- `noop`：沒有異動或沒有可儲存資料。

若錯誤資料跨越分頁，`row` 必須代表完整 draft 的資料列位置，而不是目前畫面的相對列號；若資料可能排序，應一併保留穩定的 record key 供前端核對。

只要表格允許排序或後端回傳順序可能不同，錯誤定位必須優先使用 `recordKey`，再以目前完整 draft 找出實際列號與頁次；`row` 僅作為無穩定識別值時的 fallback。不得直接拿資料庫原始順序的列號定位排序後畫面。

結果至少提供狀態、訊息、成功／跳過／錯誤筆數，以及需要同步至 draft 的最新資料。`partial` 時只以後端正式資料更新成功列，錯誤列繼續使用原 draft；沒有異動時也回傳 `noop`，不以空回應表示成功。

正式資料修改頁若要在儲存後標示本次修改，後端應另回傳 `saved_cells`：每項包含穩定的 `recordKey` 與 `field`。只列出本次確實寫入的既有資料欄位，不使用 `updated_at`、目前時間或前端送出內容推測；一般輸入頁即使回傳此欄位也不得顯示已儲存標記。

`updated_at` 或版本欄可用於後端防止並行修改覆蓋，但不可拿來推測哪些儲存格應顯示藍色。正式修改送出時研究 adapter 應帶回載入時版本；後端偵測版本過期時依資料輸入與修改規範回傳 HTTP 409、穩定 `recordKey` 與目前資料。session 必須保留使用者 draft，顯示衝突原因，不得把後端或前端任一版本自動覆蓋另一版本。

正式修改 adapter 套用後端權威資料時，若舊端點尚未回傳 `saved_cells`，可使用 session 的 `savedCellsForRows()` 比對載入時 baseline 與後端回傳資料作為相容性保險；必須限定白名單資料欄位及穩定 record key，不得比較維運欄位。新端點仍應以後端 `saved_cells` 為準。

若研究流程允許先保存未通過研究規則的工作資料，API 仍須回傳最新完整 `data`，並以 `partial` 與 `errors` 表示待修正內容；前端要用回傳資料取代已保存的 draft、保留錯誤定位，且不得顯示為綠色成功。研究專屬的錯誤欄位與保存語意寫在研究技術維護文件。新增、儲存或刪除回傳新 `data` 時，必須先同步完整 draft，再重畫目前頁；刪除造成總頁數縮減時，頁碼須收斂到最後一個有效頁面。

後端權威資料的同步統一使用 `HandsontableEntrySession.applyServerRows()`，不得由各工作項目自行排列 `replace draft`、`mark clean` 與 `loadData` 的順序。此方法負責：略過舊畫面的反向同步、以後端完整資料替換 draft、維持在有效頁碼、清除 dirty 狀態，再重畫目前頁。研究 adapter 決定何種結果可以套用權威資料；驗證失敗且內容尚未全部保存時，不得覆蓋使用者尚待修正的輸入。

## 七、表格內的分頁與資料範圍

- 工作單位與頁面導覽順序由後端傳入，Handsontable 不自行依顯示文字排序。
- 切換表格頁次或資料範圍前必須先通過共用 guard；允許切換時再把目前內容同步至 draft。
- 分頁只切換顯示範圍，不得使未顯示列從送出資料中消失。
- 是否顯示分頁控制必須依該表格實際 `pageSize` 判斷，不得在共用元件寫入固定筆數。
- `pageSize` 與是否啟用分頁由研究 adapter 提供，並記錄在研究技術維護文件；共用 `HandsontablePaginationDraft` 只負責完整 draft、顯示範圍、導覽狀態與未儲存防護。
- 只要完整 draft 中存在未儲存異動，上一頁、下一頁、指定頁與改變每頁筆數皆必須阻止。
- 固定名單的 record key 必須穩定，重新排序後仍能對應原資料。
- `HandsontablePaginationDraft.create()` 可用 `recordKey` 指定穩定識別欄位，未指定預設為 `id`；錯誤定位與標示須使用同一個設定，不得在分頁公版寫死研究識別欄位。
- 批次邊界與完成條件屬頁面流程及研究規則，不由 Handsontable 自行決定。

## 八、新介面實作檢查表

新增 Handsontable 介面時，至少確認：

- [ ] 使用專案既有 Handsontable 版本。
- [ ] 欄位採白名單設定。
- [ ] 識別欄唯讀，且後端重新核對。
- [ ] instance 重建前會 destroy。
- [ ] 經 Livewire 切換工作單位後再返回，會辨識同 id 的新 DOM 節點並重建表格，不會更新已脫離文件的舊 instance。
- [ ] 分頁與切換工作單位均經過共用 guard，dirty 時會阻止並提示先儲存。
- [ ] 重新整理、關閉頁籤與離開網站時有未儲存提示。
- [ ] 前端錯誤不會清除原輸入。
- [ ] 正確列可逐筆成功，錯誤列仍保留原 draft。
- [ ] 空白／未啟動列會跳過，不當成錯誤。
- [ ] 回傳包含 status、message、counts 與結構化 errors。
- [ ] 錯誤包含 row、field、code、message。
- [ ] 可定位第一個錯誤儲存格。
- [ ] 儲存期間防止重複送出。
- [ ] Handsontable 上下方均有相同儲存按鈕，兩者共用狀態且 id 不重複。
- [ ] 成功、無異動與失敗都有清楚回饋。
- [ ] 正式修改使用穩定 record key；需要並行保護時會送出版本並處理 HTTP 409，且不清除使用者 draft。
- [ ] 一般列高由共用 layout 設為 35px，研究 CSS 沒有另設資料列高度；Date 欄寬為 120px（研究有明確需求時才加寬）。
- [ ] 資料列與 row header 的水平格線由第一列到最後一列均完全對齊，沒有因 `td`／`th` padding 不同而產生落差。
- [ ] 一般資料格、唯讀格與 row header 的文字均在標準列高中垂直置中。
- [ ] 所有備註欄資料格皆由公版 note class 顯示為80%字級；非 `note` 資料鍵已在欄位設定標記 `isNote: true`。
- [ ] 已核對最終 computed style，沒有全域或研究 CSS 覆蓋公版的列高、padding、box-sizing、寬度、overflow 或 overlay 位置。
- [ ] 欄寬、掛載節點寬度及 Handsontable width 使用同一份可見欄寬計算結果。
- [ ] 可完整展開時沒有 Handsontable 內部水平或垂直捲軸。
- [ ] 輸入或修改頁面已符合資料輸入與修改介面規範。
- [ ] 研究專屬規則已寫入該研究文件。

既有介面不可只逐項勾選本節後一次全面改寫；其盤點、分階段替換、舊路徑清除與逐頁驗收依[既有資料輸入介面公版化 SOP](../operations/migrating-existing-data-entry.md)執行。

## 九、既有介面的文件歸屬

本文件不維護各研究的套用進度或待辦。既有介面的盤點與遷移方法統一見[既有資料輸入介面公版化 SOP](../operations/migrating-existing-data-entry.md)；每個研究實際使用的元件、adapter、分頁設定、相容層與未完成項目，統一寫在該研究的 `technical-maintenance.md`。

若研究現況改變，只更新研究文件與必要的變更紀錄；只有跨研究契約本身改變時，才修改本規範。

表格定寬卡片可使用 `.workspace-grid-panel--table-sized`，並呼叫 `HandsontableEntryLayout.sizePanel(container, tableWidth)`。共用 helper 依表格寬度加上卡片實際 padding 與 border 設定卡片寬度，說明文字只在卡片內換行。多卡片靠左時於頁面使用 `.workspace-entry-page--left-panels`，不改變其他頁面原有的排列。

少量固定列的輔助表格可將 `<x-data-entry.handsontable>` 設為 `:show-top-save="false"`，僅保留下方儲存與回饋；預設仍為上下都有。此為版型選項，不改變儲存、草稿及錯誤處理契約，研究技術文件須記錄採用原因。

多張相依表格需要一起儲存時，可在 `data-entry/handsontable` 設定 `showSave=false` 隱藏各表儲存列，由頁面提供統一儲存按鈕；表格仍使用公版容器與樣式。

### 完整草稿與分頁生命週期的選用介面

需在篩選後重建 Handsontable 的 adapter，可於 `HandsontableEntrySession.create()` 傳入 `readRows`，讓 session 同步完整資料而非僅目前可見列；`markChanges` 與 `focusFirstError` 的 `resolveRow` 分別轉換可見列與完整列索引。`setDirty` 供多表整批儲存 adapter 依可儲存欄位差異更新狀態。

瀏覽器分頁內的重新載入保留可選用 `storageKey`，依使用者、研究、模式及資料範圍隔離；未提供時維持原本記憶體行為。adapter 須先讀 `restoredRows()` 套回完整草稿，再綁定 `readRows` 所指資料與表格。`hasDraftConflict()` 為真代表載入基準已改變，不套用舊資料、不覆寫已存草稿；adapter 應鎖定編輯並提供下載確認及明確捨棄操作。儲存成功 `markClean` 清除持久化草稿。此機制限同一瀏覽器分頁，不作跨裝置備份。
