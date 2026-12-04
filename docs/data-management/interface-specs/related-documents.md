# 相關文件頁面規範

> 分類：資料管理系統／介面規範

本文件定義後台工作項目的「相關文件」頁面共通結構。各調查的記錄紙欄位、版面與產生方式不同，不在本文件統一規定。

每木及 GEO-TREES 的 PDF 版面另依[每木調查紀錄紙共用格式](../research/shared/tree/record-paper.md)，以福山版為基準，各區可依已確認需求微調。

## 一、入口與頁籤

1. 「相關文件」放在工作項目第一個主頁籤。
2. 從工作選擇頁點入工作項目時，直接進入「相關文件」，不先顯示空白首頁或說明頁。
3. 目前頁籤沿用工作項目導覽列的 `now` 樣式。
4. 頁籤已表明「相關文件」時，內容區不重複增加「相關文件」頁面標題與說明。
5. 內容外層使用 `.workspace-content-body workspace-content-body--standard`，寬度上限為 1100px；只有單張且內容簡短的頁面才改用 `.workspace-content-body--narrow`。
6. 多張功能卡片使用 `.workspace-card-grid` 排列。桌面版預設兩欄；若該工作項目有三張內容量相近、適合同列的卡片，可加上 `.workspace-card-grid--three-columns`。螢幕寬度不足時兩種排列都自動改為單欄。

## 二、文件方塊

調查說明、樣區圖、輸入檢查流程或下載功能各自使用獨立 `.text_box`，基本結構為：

1. `h2`：說明文件或功能名稱。
2. `hr`：分隔標題與操作區。
3. 內容：使用簡短說明、`ol`、`ul`、下載連結或該功能需要的控制項。

下載檔或外部文件在新分頁開啟。尚未完成的功能不可先套用其他調查的格式；可暫時顯示「格式確認後加入」。

標準結構：

```blade
<div class="workspace-content-body workspace-content-body--standard">
    <div class="workspace-card-grid">
        <section class="text_box">
            <h2>功能名稱</h2>
            <hr>
            <p>功能說明與操作</p>
        </section>
    </div>
</div>
```

三張卡片需要維持同列時，只在該工作項目的 grid 增加版型 modifier：

```blade
<div class="workspace-card-grid workspace-card-grid--three-columns">
    {{-- 三張相關文件卡片 --}}
</div>
```

欄數由共用 modifier 控制，不寫行內 `grid-template-columns`，也不建立研究名稱專屬 grid class。卡片內容過長或只有兩個主要功能時維持預設兩欄。

## 三、記錄紙功能

新增記錄紙前，必須在該研究工作項目的文件中先確認：

- 紙張方向、分頁方式與每頁筆數。
- 欄位、欄寬及上次調查資料的呈現方式。
- 收錄哪些個體與排序規則。
- 是否需要自訂範圍或固定分段下載。
- 檔案格式及檔名。

在規格確認前，不以一般小苗、每木或其他調查的記錄紙推定新工作項目的格式。
