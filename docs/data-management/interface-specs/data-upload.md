# 資料上傳頁面規範

> 分類：資料管理系統／介面規範

本文件定義工作項目「資料上傳」頁面的固定版型。檔案格式、必要欄位、整理規則、寫入資料表與權限仍由各工作項目定義。

## 一、頁面外框

1. 頁面使用 `.workspace-content-body workspace-content-body--standard`，寬度上限為 1100px，整體水平置中，內部文字靠左。
2. 頁面主標題使用 `<x-workspace-page-header>` 共用元件，由元件輸出黑色 `h2`；透過 slot 接續放置可上傳檔案、限制及資料保留方式的簡短說明。
3. 不在頁面、intro 或 grid 重複寫固定寬度或 `calc(100vw - ...)`。

## 二、處理流程

1. 上傳前需要說明處理階段時，放在主標題下方的獨立流程區塊。
2. 流程區塊使用 `.workspace-note workspace-upload-flow`，以共用 note 外觀呈現；標題直接使用 `h6`，不加 `hr`，不使用全域特殊展示樣式的 `h3`。
3. 處理步驟使用有序清單；失敗後保留哪些資料與如何續傳，放在清單下方說明。
4. 成功與錯誤訊息分別使用 `.app-feedback-note--success` 與 `.app-feedback-note--error`。

## 三、上傳卡片

1. 每個資料集使用獨立 `.text_box`，卡片標題使用 `h2` 並接 `hr`。
2. 卡片依序顯示現有資料筆數、欄位或格式說明、檔案欄及上傳／匯入按鈕。
3. 上傳與匯入同步處理、需要等待時，表單加上 `data-form-loading`，並在表單內放置 `<x-form-loading>處理中文字</x-form-loading>`；送出後由共用 layout 顯示轉圈與文字，並停用送出鈕，防止重複送出。不在按鈕上另寫停用程式。
4. 同頁有多個上傳類型時，使用共用 `.workspace-upload-grid`；不另建研究專屬的同用途 grid class。
5. 標準桌面版使用兩欄；視窗寬度 800px 以下改為單欄。
6. 檔案欄與按鈕使用實際表單元素，不以連結或只靠 JavaScript 取代送出行為。

## 四、標準結構

```blade
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="資料上傳">
        <p>可上傳格式與保留方式。</p>
    </x-workspace-page-header>

    <section class="workspace-note workspace-upload-flow" aria-labelledby="upload-flow-title">
        <h6 id="upload-flow-title">上傳處理流程</h6>
        <ol>
            <li>儲存原始資料。</li>
            <li>整理並寫入正式資料。</li>
        </ol>
    </section>

    <div class="workspace-upload-grid">
        <form class="text_box" method="POST" enctype="multipart/form-data">
            <h2>資料集名稱</h2>
            <hr>
            <p>檔案欄位說明</p>
            <input type="file" name="spreadsheet" required>
            <button type="submit">上傳並匯入</button>
        </form>
    </div>
</div>
```

`<x-workspace-page-header>` 是各工作頁共用的頁面標題元件，`.workspace-note` 是共用說明區塊。`.workspace-upload-flow`、`.workspace-upload-grid` 與 `.workspace-upload-meta` 為資料上傳頁的固定版型 class。研究專屬 class 只能處理確實不同的操作或內容，不重複定義外框、標題、note、卡片 grid 或響應式切換。

## 五、修改前檢查

- 頁面是否使用 `--standard` 外框，並保持內部靠左。
- 頁面標題與說明是否使用 `<x-workspace-page-header>`。
- 卡片是否使用 `h2 + hr`。
- 流程區塊是否使用 `.workspace-note`，並以不加 `hr` 的 `h6` 為標題。
- 上傳卡片是否使用 `h2 + hr`。
- 上傳框、按鈕、驗證與後端 route 是否保留。
- 兩欄在 800px 以下是否改為單欄。
