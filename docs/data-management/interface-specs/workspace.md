# 工作項目介面規範

> 分類：資料管理系統／介面規範

新增研究工作項目以「小苗實驗」為工作區外框與資料輸入版型的標準範本；研究欄位與業務規則仍由各工作項目自行定義。既有頁面重整時也依本文件逐步統一，不再另外建立新的外框、卡片或表格排版方式。

## CSS 分區與責任

- 本規範的共用樣式集中在 `public/css/data-management/`，並且只由資料管理系統的 `layouts/adminapp` 載入；前台與 CMS 不得載入這個目錄。
- `workspace.css` 負責頁面外框、內容寬度及頁面標題；`components.css` 負責導覽連結、卡片排列、note、基本資訊與操作區。
- `data-entry.css` 負責資料輸入外框、工作單位導覽、Handsontable 容器及儲存操作；`data-viewer.css` 負責資料檢視頁籤、摘要、篩選狀態及資料表 wrapper。
- `data-transfer.css` 負責資料上傳、下載及欄位說明排列。研究專屬資料規則不可寫入上述公版檔案。
- 尚未重整的工作項目保留既有 class 與研究 CSS；修改該頁面時再逐步換用公版 class，不為了搬移 CSS 一次改動所有舊介面。
- 舊頁進入重整範圍時，必須盤點 layout 載入的全域 CSS、研究 CSS、頁面 style、行內 style 與 JavaScript 動態 style。凡外框、寬度、間距、標題、卡片、note、grid、導覽、表單欄寬及回饋等公版已有定義者，頁面必須停止使用同用途的專屬規則。
- 舊研究 CSS 若仍服務其他尚未重整頁面，可以暫留，但不得繼續影響已公版化頁面；待所有引用者完成遷移並以全文搜尋確認後再刪除。不可為清理單頁而連帶改變其他舊頁。

## 頁面結構

- 工作項目的 layout 應延伸 `layouts/app2`，並沿用 `includes.header2`、頁首工作列與既有 footer。
- 主內容外層使用 `.content`，確保內容區撐滿剩餘視窗高度，footer 位於頁面底部。
- 頁面內容區使用 `.workspace-content-page`；內容卡片一律使用 `.text_box`。
- 一般頁面內容外層使用 `.workspace-content-body`；較少量的說明或功能卡片可加 `.workspace-content-body--narrow`，寬度上限為 900px。
- 頁面標題一律在卡片外使用 `<x-workspace-page-header>`；元件輸出黑色 `h2`，可透過 slot 放說明、操作者資訊或回饋。標題與第一個 slot 內容固定間隔 12px，整個標題元件與下一區塊固定間隔 18px。不得在各頁直接放裸 `h2`，或替標題、說明與下一區塊加行內 margin。可省略頁首的頁面及卡片標題的使用時機，依[頁面標題與卡片標題](#頁面標題與卡片標題)。
- 一般工作頁使用 `.workspace-content-body--standard`，寬度上限為 1100px；頁面不再重複寫 `width:min(...)` 或視窗寬度算式。
- 資料檢視主卡片需要依資料表寬度收合時，內容外層使用 `.workspace-content-body--table-width`，主卡片使用 `.workspace-grid-panel--table-width`；整個內容單位置中，卡片寬度由表格、頁籤或摘要中最寬的內容決定。
- 一般功能卡片需並排時使用 `.workspace-card-grid`；桌面版兩欄、窄螢幕單欄；grid 內卡片設 min-width:0，避免寬表格反過來撐開卡片，由表格自己的捲動容器處理。單張卡片需要獨佔一列時加 `.workspace-card-grid__item--full`，不用行內寬度或另建 grid。
- 內容頁只有一張主要表格卡片時不必包 `.workspace-card-grid`；直接使用上述 `table-width` 外框。需要兩張以上卡片並排或跨欄時才使用 card grid。
- `standard` 頁面只有一張一般資訊卡片，且卡片不需要撐滿 1100px 時，可在內容外層加 `.workspace-content-body--single-card`；卡片維持最大 760px 並在 standard 內容區內水平置中，不要為單一頁面另寫 margin 或固定 left。
- 一般流程、提示或背景說明可使用 `.workspace-note`；該 class 統一淺色背景、邊框與內距，內部標題使用 `h6`，不套用 `.text_box` 也不加 `hr`。
- `.workspace-note` 內的 `.workspace-notice-list` 使用一般字重，只以 `<strong>` 標出重點，不整段加粗。
- 不要替 `.text_box` 另加陰影、不同圓角、特殊背景或另一套邊框。若只需控制排版，可增加不改變外觀的功能 class。
- 各工作項目的 layout 必須在 `@yield` 內容外使用 `.workspace-content-page`；標準工作頁再加 `.workspace-content-page--centered`。頁面不得各自重複設定相同的 `width:100%`、`padding` 與置中規則。
- 資料輸入頁的標題、注意事項連結、操作者資訊、工作單位導覽及功能卡片共同包在 `.workspace-content-body--table-width`；整個頁面內容單位依最寬內容收合後水平置中，單位內文字與控制項仍靠左。
- 不得再建立 `.seedling-entry-page`、`.seeds-entry-page` 等研究名稱不同但用途相同的頁面外框 class；研究頁只在確實有專屬功能或內容差異時增加 class。
- 有工具列及資料表的工作頁，必須使用 `.workspace-content-panel`、`.workspace-grid-section`、`.workspace-grid-toolbar`、`.workspace-grid-viewport` 與 `.workspace-grid-actions` 組成固定結構；資料輸入／修改的操作說明一律由 `<x-data-entry.note>` 輸出 `.workspace-content-notice`。這些 class 統一外框與各區塊責任，仍保留 `.text_box` 的既有外觀。
- `.workspace-grid-toolbar` 與下方表格 viewport 保留 12px 間距；資料筆數、分頁及導覽操作均放在 toolbar，不緊貼表頭。
- 資料輸入主卡片加上 `.workspace-grid-panel--table-width` 依實際表格寬度收合；頁面整體置中由外層 `.workspace-content-body--table-width` 負責，卡片內的標題、`p`、note、toolbar 與資料內容仍靠左。
- `--table-width` 內容外層若直接包含 `.workspace-card-grid`，網格由表格卡片的內容寬度收合，資料卡片沿用 `.workspace-grid-panel--table-width`。不要在研究個別 CSS 重複設定相同的頁寬規則。
- 表格外層、卡片網格或表格卡片的直屬 `.data-entry-note`，以及表格寬度頁面共用頁首內的 `.workspace-note`，使用 inline-size containment，不參與固有寬度計算，只在表格決定的寬度內換行；窄螢幕以表格容器橫向捲動，不讓整頁溢出。
- 說明區、工具列與資料表 viewport 分層放置，不可讓說明框寬度決定 Handsontable 寬度，也不可把儲存按鈕放進 Handsontable 掛載節點。
- 新工作項目不得省略這組外框或另建同用途 class；研究確實不需要 toolbar 時可不顯示 toolbar，但其餘層次仍維持相同。

基本範例：

```blade
<div class="workspace-content-page workspace-content-page--centered">
    <div class="workspace-content-body workspace-content-body--standard">
        <x-workspace-page-header title="頁面標題">
            <p>注意事項與操作者資訊</p>
        </x-workspace-page-header>
        <section class="text_box">
            <h2>功能卡片</h2>
            <hr>
            <p>頁面內容</p>
        </section>
    </div>
</div>
```

## 通用頁面骨架

新增功能不是另一套介面規範。所有新增功能與既有頁面重整都先依本文件選擇最接近的頁面骨架，再引用資料表、Handsontable、上傳或其他功能規範；不得以工作項目名稱另建同用途的外框。

| 頁面骨架 | 適用內容 | 內容寬度 | 主要結構 |
| --- | --- | --- | --- |
| 一般內容頁 | 說明、單一功能或少量控制項 | `--standard` | 共用頁首＋一張或多張 `.text_box` |
| 清單頁 | 批次、狀態、檔案或紀錄清單 | `--standard`；欄位很多時 `--wide` | 共用頁首＋摘要／工具列＋`.data-table-wrap` |
| 詳情頁 | 單一批次或紀錄的狀態、附件與分區內容 | `--standard`；內容很寬時 `--wide` | 共用頁首＋操作列＋各功能卡片 |
| 表單頁 | 新增、設定或非表格式修改 | `--narrow` 或 `--standard` | 共用頁首＋表單卡片＋回饋區 |
| 寬表格頁 | 寬度應跟隨主要表格的唯讀內容 | `--table-width` | 共用頁首＋表格寬度主卡片 |
| 可編輯表格頁 | Handsontable 輸入或修改 | `--table-width` | 依資料輸入與 Handsontable 規範 |

清單頁的標準結構如下；表格細節另依[一般資料表與內容間距規範](data-table.md)：

```blade
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="功能｜清單範圍" />

    <section class="text_box">
        <div class="workspace-page-meta">統計或狀態摘要</div>
        <div class="data-table-wrap">
            <table class="tablesorter">
                <!-- thead 與 tbody -->
            </table>
        </div>
    </section>
</div>
```

清單頁只有一張主卡片，頁面名稱只寫在頁首，卡片內不加 `h2`／`hr`。

詳情頁的頁面名稱放在共用頁首。包含多個功能區時，每個功能使用獨立 `.text_box`；頁首已表明的主要內容卡片不加標題，附件、掃描檔、審核內容等附屬功能卡片各自使用 `h2 + hr`。返回清單、查看完整資料等頁面操作放在共用頁首 slot 或第一個操作列；狀態摘要使用 `.workspace-page-meta`，流程提醒使用 `.workspace-note` 或對應的 `.app-feedback-note`。研究專屬狀態、欄位與操作可以保留，但不因此建立專屬頁面外框。

含可編輯表格的內容卡片範例：

```blade
<div class="workspace-content-body workspace-content-body--table-width">
    <section class="text_box workspace-content-panel workspace-grid-panel--table-width">
        <x-data-entry.note>輸入注意事項</x-data-entry.note>
        <div class="entrytablediv workspace-grid-section">
            <div class="workspace-grid-toolbar">資料筆數與導覽操作</div>
            <div class="workspace-grid-viewport">
                <div id="data-grid" wire:ignore></div>
            </div>
            <div class="workspace-grid-actions">儲存按鈕與結果</div>
        </div>
    </section>
</div>
```

## 頁面標題與卡片標題

頁面名稱放在外層頁首；`.text_box` 內的標題只用來區分卡片。

### 外層頁首

- 頁面名稱一律以卡片外的 `<x-workspace-page-header>` 呈現，不得以裸 `h2`、卡片內 `h1` 或第一張 `.text_box` 的 `h2` 代替。
- 頁首標題寫出功能，需要時以全形「｜」接範圍，例如「資料審核｜待審核批次」、「送審資料｜審核結果與補件」。資料輸入頁首格式依[資料輸入與修改介面規範](data-editing.md#頁首與卡片標題格式)。
- 第二層導覽項目（資料輸入流程、輸入注意事項、資料輸入、資料比對、資料修改、資料匯入大表等）一律設頁首；唯一例外是有多種修改方式的資料修改頁。
- 只有下列頁面不設頁首：

| 頁面 | 頁面名稱來源 | 卡片標題 |
| --- | --- | --- |
| 相關文件、資料下載、研究成果 | 第一層導覽頁籤 | 各卡片依[相關文件](related-documents.md)、[資料下載](data-download.md)、[研究成果](research-output.md)規範使用 `h2 + hr` |
| 資料檢視 | 卡片內摘要 | 摘要 `h2` 顯示目前資料集，依[資料檢視介面規範](data-viewer.md) |
| 有多種修改方式的資料修改頁 | 第二層導覽項目 | 修改方式卡片及結果卡片各自加標題，依[資料輸入與修改介面規範](data-editing.md#24-修改既有資料) |
| 植物名錄各頁 | 名錄導覽頁籤 | 卡片依內容加 `h2 + hr` |

- 尚未建置功能的占位頁依該頁籤的功能判斷：上述頁籤不設頁首，其餘設頁首。

### 卡片標題

- `.text_box` 內只有需要區分時才加 `h2` 並接 `hr`：
  1. 同頁有兩張以上功能不同的卡片：附屬功能卡片須加標題；頁首已表明主要內容時，主要卡片可不加標題。
  2. 卡片代表特定位置、期次或資料集：即使只有一張也加標題，格式為「資料類型｜位置」、「資料類型｜期次（日期）」或「資料集名稱＋功能」。
- 頁首已表明內容的單一主卡片不加 `h2`／`hr`，直接從摘要、工具列、表單或表格開始；卡片標題不得重複頁首文字。
- 不設頁首的頁面，卡片標題是頁面上唯一的標題，依上表所列規範保留，不受前一條限制。
- 同一張卡片內不以多個 `h2` 分段；可獨立的內容拆成多張 `.text_box`。

## 標題與訊息

- 頁首與卡片標題的使用時機依[頁面標題與卡片標題](#頁面標題與卡片標題)；`.text_box` 卡片標題統一使用 `<h2>` 並接 `<hr>`。不要自行建立不同字級、字型、顏色或間距的標題元件。
- 共用頁首內的標題、操作列、摘要、note 與回饋區依公版保留 12px 垂直間距；頁面不得以行內 margin 修補相鄰區塊過近的問題。
- 非 `.text_box` 的輕量提示區塊可依元件規範使用其他標題層級；例如 `.workspace-note` 使用不加 `hr` 的 `h6`，不可套用到內容卡片。
- 成功與錯誤訊息分別使用 `.app-feedback-note--success`、`.app-feedback-note--error`，並保留 `.app-feedback-note` 基礎 class。一般 Laravel redirect 的 `session('status')` 與 validation errors 使用 `<x-app-feedback>`，與新增／儲存資料的回饋外觀一致；不得為研究流程另建同用途訊息 partial。
- 按鈕、輸入欄位與表格優先沿用全站既有樣式；只有功能確實需要時才增加局部排版 CSS。
- 文字類輸入框（text、search、number、date 等）與 `select` 由 `components.css` 統一為 border-box、高度 28px，文字框不得比選單矮；頁面不另寫同用途高度。篩選或表單欄位名稱放在控制項外的 `<label>`，不寫在選單選項內。
- 新增、編輯單筆資料的表單以 `<x-data-entry.special-modification variant="fields">` 對話框開在畫面上，避免表單位置離觸發按鈕太遠；Livewire 頁面在元件加上 `wire:ignore.self` 保留開啟狀態。
- 使用 `<a>` 實作但外觀與用途屬於按鈕的操作，必須加上 `.workspace-button-link`；正常、已造訪、hover、focus 與 active 狀態都不顯示文字底線。一般內文連結不套用此 class，仍保留連結辨識方式。

## 導覽列

- 第一層使用 `.headerlist`、`.list`；第二層使用 `.listinner`、`.innerlist`。
- 第二層最後一個項目保留 `<hr>`，使 bar 高度與既有小苗、死亡率、種子介面一致。
- 管理員限定項目必須同時做到「介面不顯示」及路由 `admin` middleware 防護。
- 研究工作項目的第一層與第二層導覽必須使用共用 Blade 元件 `components/workspace-navigation.blade.php`，由 layout 提供頁籤設定陣列。
- 導覽連結由元件自動加入 `.workspace-navigation-link`；工作項目不應再建立只用來移除連結底線的專用 class。
- 目前頁籤與第二層項目的 `now` 狀態，應由具名 route 或 controller 提供的 page key 自動判斷。
- 個別頁面不得再以 jQuery／JavaScript 寫死 `.list1`、`.list4` 等 class 來設定選取狀態；搬動頁面時只修改 layout 的 route／page key 對應。
- 舊介面若必須保留 `type`、`data-url` 或既有 `.listN` class，應透過共用元件的設定值輸出，不在頁面重複建立導覽 HTML。

### 第一層頁籤順序

頁籤依下列順序排列；除「相關文件」及「資料檢視」外，其餘皆依研究功能選配：

1. 相關文件。
2. 資料上傳（管理員限定）。
3. 調查進度。
4. 資料輸入。
5. 資料處理（管理員限定）。
6. 資料檢視。
7. 資料下載（開放給具有該工作項目權限的使用者）。
8. 研究成果。

「資料上傳」包含原始檔匯入、格式檢查及緊接上傳執行的初步整理。「資料處理」用於資料修改、資料新增及資料匯入大表，不把下載功能放在資料處理內。

### 資料輸入第二層

依實際調查流程選用並依下列順序排列：

1. 資料輸入流程：僅在包含送審、補件或多角色結案等多階段操作時使用。
2. 輸入注意事項。
3. 單次輸入使用「資料輸入」；雙次輸入使用「第一次輸入」、「第二次輸入」。
4. 資料比對。
5. 植株位置輸入。
6. 物種清單。

「資料輸入流程」、「植株位置輸入」與「物種清單」是選配功能；物種清單供需要維護調查物種的工作項目採用，未開發時可依需求保留共用占位版型，不代表已提供編輯功能。流程頁與注意事項頁使用相同的[資料輸入流程與注意事項共用格式](data-entry-notice.md)。「調查進度」不屬於資料輸入第二層，應放在第一層且僅於有功能時顯示。

### 資料處理第二層

依功能選用「資料處理說明」、「資料修改」、「資料新增」、「資料匯入大表」或研究專屬工具。相同目的應使用相同名稱；既有「後端資料更正」統一稱為「資料修改」。研究專屬資料表名稱（例如 census5）可保留在功能名稱中。

## 新增前檢查

1. 桌面版內容是否滿版並由 `.content` 撐高。
2. footer 是否在內容不足一頁時仍位於視窗底部。
3. 所有內容卡片是否使用原生 `.text_box`，且沒有自訂陰影。
4. 頁面名稱是否使用卡片外的 `<x-workspace-page-header>`，或屬於可不設頁首的頁面；卡片標題是否只在需要區分時使用 `<h2><hr>`，單一主卡片未重複頁首文字。
5. 第二層工作列的高度、hover 與目前項目狀態是否和既有模組一致。
6. 權限是否同時套用到工作卡片、頁面路由及管理員限定操作。
7. Layout 是否使用 `.workspace-content-page`，並避免在個別頁面重複建立相同的內容外框。

## 待辦事項

以下只列已公版化工作項目（福山小苗、小苗實驗、種子雨、哈盆每木）中不符[頁面標題與卡片標題](#頁面標題與卡片標題)的頁面；其他尚未整理的工作項目於重整時一併套用，不另列。

- [ ] 福山種子雨「資料審核｜待審核批次」、「送審資料｜尚未結案批次」、「調查資料掃描檔清單」：頁名改放頁首，卡片不加標題。
- [ ] 福山種子雨「輸入檢查與送審」：頁名由第一張卡片移至頁首，其餘卡片保留標題。
- [ ] 福山小苗、哈盆每木的紀錄紙分段下載頁：頁名改放頁首，卡片不加標題。
