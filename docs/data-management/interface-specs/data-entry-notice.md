# 資料輸入流程與注意事項共用格式

> 分類：資料管理系統／介面規範

本文件規範各研究「資料輸入流程」與「資料輸入注意事項」頁面的共同結構。兩種頁面使用同一套外框、頁首、`.workspace-note` 與卡片 grid，不另建立流程頁專屬版型。研究專屬的操作階段、欄位定義、狀態代碼及驗證規則應寫在各研究文件，不在本文件重複定義。

## 一、頁面目的

「資料輸入流程」說明建立期次、輸入、送審、補件與結案等跨階段操作；「資料輸入注意事項」提供調查人員在開始輸入前快速確認欄位填法及特殊狀態。兩者都應以實際操作為主，避免放入歷史匯入程序或只供開發者使用的實作細節。

## 二、共用結構

頁面依下列順序呈現：

1. 頁面標題：`研究名稱＋資料輸入流程` 或 `研究名稱＋資料輸入注意事項`。
2. 頁首摘要：放入 `.workspace-note`，流程頁簡述整體作業與資料進入正式資料的時機；注意事項頁列出儲存、完成調查及其他可能造成資料遺失的操作。摘要內容使用一般字重的 `ul > li`，只以 `<strong>` 標出重點。
3. 主要內容：流程頁依操作階段或角色分卡；注意事項頁先說明共同操作，再依資料類型或研究分區說明欄位、狀態與特殊驗證。
4. 對照資料：需要頁面用途或狀態對照表時，放在獨立的跨欄卡片中。

頁首摘要應保持精簡，詳細規則放在下方對應區塊。

## 三、共用 Blade 版型

資料輸入流程與注意事項頁都使用 standard 外框、卡片外 `.workspace-note` 與可調整跨欄的卡片 grid：

```blade
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="研究名稱資料輸入流程或注意事項" />

    <div class="workspace-note">
        <ul class="workspace-notice-list">
            <li>流程摘要或重要操作提醒。</li>
        </ul>
    </div>

    <div class="workspace-card-grid workspace-card-grid--spaced">
        <section class="text_box workspace-card-grid__item--full">
            <h2>共同操作</h2>
            <hr>
            <ol>
                <li><b>欄位或操作</b>－說明內容。</li>
            </ol>
        </section>

        <section class="text_box">
            <h2>資料類型 A</h2>
            <hr>
            <p>類型專屬說明。</p>
        </section>

        <section class="text_box">
            <h2>資料類型 B</h2>
            <hr>
            <p>類型專屬說明。</p>
        </section>
    </div>
</div>
```

使用的共用 class：

| Class | 用途 |
| --- | --- |
| `workspace-content-body--standard` | 將整頁限制在 1100px 內並水平置中 |
| `workspace-note` | 以共用淺色外框在卡片外顯示頁首流程摘要或重要提醒 |
| `workspace-notice-list` | 頁首摘要清單，一般字重，保留清單預設縮排與間距；重點以 `<strong>` 標示 |
| `workspace-card-grid` | 以桌面兩欄、窄螢幕單欄排列流程或注意事項卡片 |
| `workspace-card-grid--spaced` | 在頁首摘要與卡片 grid 之間保留固定間距 |
| `workspace-card-grid__item--full` | 讓個別卡片跨滿兩欄，其他卡片維持單欄 |
| `text_box` | 顯示有一致邊界與留白的內容卡片 |
| `line` | 標示需要特別注意的短句；不可用於整段文字 |

## 四、版面規則

- 整頁使用 `.workspace-content-body--standard`，不在頁面或卡片另寫固定寬度。
- 頁面標題使用 `<x-workspace-page-header>` 放在卡片外；頁首流程摘要或重要提醒使用 `.workspace-note`，不放入 `.text_box`、`.text_box2` 或另建研究專屬 note。
- `.workspace-note` 內文一律使用 `<ul class="workspace-notice-list"><li>…</li></ul>`；不直接放 `p`。單句摘要也使用一個 `li`，項目使用一般字重，只以 `<strong>` 標出重點，不整段加粗。
- 卡片 grid 預設兩欄；內容較長或屬於全頁共同規則的卡片，可以 `.workspace-card-grid__item--full` 個別設定為跨兩欄。
- 視窗寬度 800px 以下時，所有卡片回到單欄。
- 同一區塊只說明一個主題；不同研究、不同資料類型應分成不同區塊。
- 流程與注意事項卡片沿用既有小苗輸入格式，卡片標題使用 `h2` 並接 `hr`。
- 操作順序使用有序清單；純粹並列的提醒才使用無序清單。
- 頁面用途或狀態對照表放入 `.data-table-wrap`；不建立研究專屬水平捲動 wrapper。
- 欄位名稱、按鈕名稱及狀態代碼使用粗體，特殊值使用反引號或粗體。
- 不另外建立研究專屬色彩與卡片樣式，優先沿用現有共用 class。

## 五、內容規則

輸入注意事項至少應涵蓋：

1. 實際調查日期如何填寫。
2. 資料如何分組及切換。
3. 哪些欄位可輸入、哪些欄位唯讀。
4. 一般量測值與特殊狀態如何填寫。
5. 儲存、錯誤修正及完成調查的操作順序。
6. 會停止後續追蹤或改變名單的狀態。

若設有獨立資料輸入流程頁，至少應說明：

1. 如何建立或選擇調查期次。
2. 資料輸入、儲存與整批檢查的順序。
3. 送審後是否鎖定，以及何時可開始下一期。
4. 補件、管理員審核與匯入正式資料的時機。

頁面文字必須與實際系統行為一致。功能、欄位或驗證規則變更時，應同時更新：

- 資料輸入流程與注意事項頁面。
- 研究專屬資料輸入文件。
- 研究資料規格文件中受影響的規則。

## 六、參考實作

- [小苗實驗輸入注意事項](../../../resources/views/pages/fushan/seedling-experiment/workspace.blade.php)
- [福山種子雨資料輸入流程](../../../resources/views/pages/fushan/seeds_workflow.blade.php)
- [小苗實驗資料輸入注意事項、介面與操作流程](../research/fushan/seedling-experiment/data-entry.md)
- [資料輸入與修改介面規範](data-editing.md)
