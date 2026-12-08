# 研究成果頁面規範

> 分類：資料管理系統／介面規範

本文件定義資料管理系統內研究成果頁的固定外框與共用操作元件。各工作項目的成果項目、計算方式、圖表與下載內容仍由研究文件個別定義。

## 一、固定版型

1. 整頁使用 `.workspace-content-body workspace-content-body--standard research-output-page`，寬度上限為 1100px，頁面置中且內部文字靠左。
2. 不另設頁面主標題；頁面內容直接從使用說明 note 開始，避免與導覽列的「研究成果」重複。
3. 操作方式放在頁面最上方的 `.workspace-note`；note 標題使用 `h6`，內容以清單說明套用範圍、展開成果與等候產圖等共同操作。
4. 資料範圍與研究成果項目各使用一張 `.text_box`，卡片標題均使用 `h2 + hr`。
5. 不因版型調整改變成果查詢、延遲載入、圖表產生、檔案下載、快取或 session 清理行為。

```blade
<div class="workspace-content-body workspace-content-body--standard research-output-page">
    <aside class="workspace-note">
        <h6>使用說明</h6>
        <ul><!-- 共通操作說明 --></ul>
    </aside>

    <section class="text_box">
        <h2>資料範圍</h2>
        <hr>
        <x-research-output.range-selector ... />
    </section>

    <section class="text_box">
        <h2>研究成果項目</h2>
        <hr>
        <x-research-output.item-list ... />
    </section>
</div>
```

## 二、共用元件

### 資料範圍

使用 `<x-research-output.range-selector>`。元件固定輸出起訖 census、GET 表單及「套用」按鈕；工作項目傳入選項、目前值、元素 ID 前綴與無資料提示。桌面版將「從＋選單、到＋選單、套用」固定為同一橫排，標籤不可置於選單上方；800px 以下才改為單欄。

### 成果項目

使用 `<x-research-output.item-list>`。元件負責尚未套用時的提示，以及套用後的 `details / summary` 清單。個別頁面的 JavaScript 仍以 `.js-research-output-detail`、`.js-research-output-body` 和 `data-item` 延遲載入成果。

共用樣式集中於 `public/css/data-management/research-output.css`，工作項目 CSS 不應重複定義範圍表單或摺疊清單外框。

## 三、內容與響應式原則

1. 圖表、摘要、表格及下載連結放在對應成果項目的 body 內，不另設固定欄數。
2. 圖表寬度不得撐破卡片；既有成果產生內容可逐頁整理，但外層必須先使用公版元件。
3. 錯誤、載入中與無資料訊息分別使用 `.research-output-error-message`、`.research-output-loading-message`、`.research-output-empty-message`。
4. 小螢幕時表單、下拉選單與按鈕改為整行寬度，成果內容取消左側縮排。

## 四、檢查清單

- 是否使用 `--standard` 並整頁置中、內容靠左。
- 是否省略重複的頁面主標題，並直接從使用說明 note 開始。
- 使用說明是否使用 `.workspace-note`。
- 資料範圍與成果清單是否各自使用 `.text_box` 與 `h2 + hr`。
- 是否使用兩個研究成果共用 Blade 元件，而非工作項目行內樣式。
- 未套用、載入中、無資料及錯誤狀態是否均有明確訊息。
- 原有查詢、圖表、下載、快取及 session 清理功能是否保持不變。

## 五、圖表計算說明頁

說明頁使用共用 `<x-workspace-page-header>`。頁首標題與返回連結的垂直間距由 `public/css/data-management/workspace.css` 的 `.workspace-page-header` 統一管理：直向 flex 排列，子元素間距 12px、頁首下方 18px；避免以行內連結的 margin 排版或在個別頁面重複補間距。
