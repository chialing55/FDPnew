# 福山｜小苗實驗

> 文件維護日期：2026-11-21

管理地被實驗第一期、地被實驗第二期及溫室實驗的歷史資料、每月調查、檢視與下載。主要資料庫為 `fs_seedling_exp`。

## 文件目錄

1. [小苗實驗總說明](data-spec.md)
   - 實驗範圍與資料分層
   - 正式資料表、狀態與量測識別值
   - 地被第一期、第二期及溫室實驗的長期規格
   - [資料字典](data-dictionary.md)：本機全部資料表結構、鍵值、關聯與待確認事項
2. [相關文件](related-documents.md)
   - [紀錄紙檔案](related-documents.md#紀錄紙檔案)
   - [資料來源與排序](related-documents.md#資料來源與排序)
   - [地被實驗第二期欄位](related-documents.md#地被實驗第二期欄位)
   - [溫室實驗差異](related-documents.md#溫室實驗差異)
   - [與資料輸入批次的關係](related-documents.md#與資料輸入批次的關係)
3. [資料上傳](data-upload.md)（限管理員）
   - [歷史資料匯入整理](historical-data-import.md)
   - [第一期原始資料人工修正](phase1-manual-corrections.md)
   - [第二期原始資料人工修正](phase2-manual-corrections.md)
4. [資料輸入](data-entry.md)
   - [整體流程](data-entry.md#整體流程)
   - [輸入注意事項](data-entry.md#輸入注意事項)
   - [地被實驗第二期與溫室實驗](data-entry.md#地被實驗第二期與溫室實驗)
   - [輸入欄位](data-entry.md#輸入欄位)
   - [驗證與儲存](data-entry.md#驗證與儲存)
   - [完成本期與建立下期](data-entry.md#完成本期與建立下期)
5. [資料檢視](data-viewer.md)
6. [資料下載](data-download.md)（具有小苗實驗工作項目權限者）
7. [程式維護對照](technical-maintenance.md)

## 系統範圍

- 地被實驗第一期已結束，只保留歷史資料檢視與下載，不提供新的日常輸入。
- 地被實驗第二期與溫室實驗共用每月調查批次、固定名單、儲存、完成檢查及 G 復活流程；地被實驗依樣區組導覽，溫室實驗依調查順序與紀錄紙每 49 筆分頁，Treatment、Density、子葉數等差異由工作項目設定處理。
- 歷史資料上傳與資料匯入大表已完成，原則上不再上傳新檔；頁面及程式保留供來源追溯、人工修正查核與必要時重建。
- 資料上傳限管理員；資料下載、日常資料輸入與資料檢視依工作項目權限開放。
- 目前沒有獨立的資料處理頁籤；歷史 raw、cleaned 與正式資料建立流程仍位於資料上傳。

## 文件維護原則

- 使用者操作、資料來源與判讀方式寫在各頁籤文件。
- `data-spec.md` 是工作項目的長期資料規格，不隸屬資料上傳；一次性的來源檔、raw／cleaned 整理、資料匯入大表結果及人工修正歸入資料上傳文件。
- Route、Controller、Livewire、Service、Blade、資料表及共用元件寫在[程式維護對照](technical-maintenance.md)。
- 輸入共同流程變動時，同步檢查地被實驗第二期與溫室實驗；實驗特有欄位與驗證仍記錄在同一份資料輸入文件。
- raw、cleaned、正式資料表或輸出欄位變動時，同步更新資料規格、上傳、檢視及下載文件。

## 待辦事項

- [x] 地被實驗第二期與溫室實驗的資料輸入頁已作為共用工作區版型範本，使用 `workspace-content-panel`、`workspace-content-notice`、`workspace-grid-section`、`workspace-grid-toolbar`、`workspace-grid-viewport` 與 `workspace-grid-actions`。
- [x] 盤點各資料表的欄位、型態、鍵值、關聯、空值、預設值與用途，建立小苗實驗[資料字典](data-dictionary.md)。
- [ ] 以正式環境輸出逐欄核對資料下載文件與下載欄位。
- [ ] 若歷史資料需重建，先依資料上傳文件重現 raw → cleaned → 資料匯入大表流程，並核對人工修正紀錄。
- [ ] 日後修改共用 Handsontable 或資料檢視元件時，同步回歸測試地被實驗第二期與溫室實驗。
- [ ] 若新增獨立資料處理或資料修改功能，先定義權限、異動紀錄、備份與回復流程，再新增頁籤。

