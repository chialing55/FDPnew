# 資料下載頁面規範

> 分類：資料管理系統／介面規範

本文件定義工作項目資料下載頁的固定外框。下載資料集、欄位與輸出規則仍由各研究文件定義。

## 一、固定版型

1. 整頁使用 `.workspace-content-body workspace-content-body--standard`，寬度上限為 1100px。
2. 不另設頁面主標題；頁面內容直接從下載說明 note 開始，避免與導覽列的「資料下載」重複。
3. 下載格式、缺值及終止紀錄等共同提醒放在下載卡片上方的獨立 `.workspace-note workspace-download-note`；標題使用 `h6` 且不加 `hr`，可封裝為研究專屬 Blade 元件。
4. 可下載資料使用一張 `.text_box`；依內容卡片規範，標題使用 `h2 + hr`。
5. 下載表格外層使用 `.data-table-wrap`，水平捲動只發生在表格區。
6. 不因版型調整改變下載 route、表單方法、按鈕或權限。

## 二、權限原則

1. 每個工作項目的下載權限由 `config/data-management.php` 的 `features.{site}.{module}.download` 集中設定，不在 route 或 Blade 個別判斷。
2. 支援 `scope`（工作項目使用者）、`admin`（具有該工作項目 scope 的管理員）及 `disabled`（隱藏且 URL 不開放）三種模式；未設定或設定值錯誤時一律視為 `disabled`。
3. 下載頁與實際檔案端點均套用相同的 `project-feature:{site},{module},download` middleware，避免只開放其中一處。
4. 導覽列的「資料下載」使用相同的 `featureAccess` 設定；切換模式時不需修改 layout。
5. 資料上傳、資料處理、正式資料修改與審核權限不因本規則而改變。
6. 位於管理員資料處理流程中的暫存檔下載不是本頁所稱的資料下載，仍可依該流程維持管理員限定。

例如只需修改一行即可切換種子雨下載權限：

```php
// config/data-management.php
'seeds' => ['download' => 'scope'],
```

將 `scope` 改成 `admin` 即只限管理員，改成 `disabled` 即完全不開放。

```blade
<div class="workspace-content-body workspace-content-body--standard">
    <aside class="workspace-note workspace-download-note">
        <h6>資料下載說明</h6>
        <!-- 格式、缺值與終止紀錄說明 -->
    </aside>

    <section class="text_box">
        <h2>可下載資料</h2>
        <hr>
        <div class="data-table-wrap">
            <table class="tablesorter"><!-- 下載資料集 --></table>
        </div>
    </section>
</div>
```

## 三、資料欄位說明

1. 每個下載資料集各使用一張 `.text_box`，標題格式為「資料集名稱＋資料欄位說明」。
2. 多張欄位說明卡片使用 `.workspace-download-field-list` 垂直排列，不以行內 margin 補間距。
3. 每張卡片使用「欄位、資料意義、限制與判讀」三欄表格，並由 `.data-table-wrap` 包覆。
4. 畫面列出的欄位名稱與順序必須和實際下載檔完全一致；修改匯出程式時同步更新頁面、研究文件與測試。

## 四、檢查清單

- 頁面是否使用 `--standard`，並確認沒有重複的頁面主標題。
- 所有 `.text_box` 標題是否使用 `h2 + hr`。
- 水平捲動是否只套在 `.data-table-wrap`。
- 下載說明是否位於下載卡片上方，並使用獨立 `.workspace-note`。
- 每個資料集是否有獨立的欄位說明卡片。
- 畫面欄位、TXT／CSV 標題列與實際輸出值是否一致。
- route、表單、按鈕、權限與檔案回應是否維持原功能。
- 下載頁與所有正式下載端點是否使用同一個 `project-feature` middleware，導覽是否使用 `featureAccess`。
