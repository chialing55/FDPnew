# 福山｜死亡率調查

> 文件維護日期：2026-12-17

管理福山樹木健康、死亡率及備註調查。

## 文件目錄

- [資料字典](data-dictionary.md)：本機全部資料表結構、鍵值、關聯與待確認事項。

1. [死亡率調查資料說明](data-spec.md)
   - 調查設定、個體與雙次輸入工作表
   - 正式資料、Status／Mode、健康欄位與完整性
2. [相關文件](related-documents.md)
   - [調查紀錄紙](related-documents.md#調查紀錄紙)
   - [工作流程紀錄](related-documents.md#工作流程紀錄)
3. [資料上傳](data-upload.md)（限管理員）
   - [匯入原始資料](survey-import.md)
   - [原始資料匯入整理](raw-data-import-processing.md)
4. [資料輸入](data-entry.md)
   - [調查年度](data-entry.md#調查年度)
   - [輸入注意事項](data-entry.md#輸入注意事項)
   - [第一次輸入與第二次輸入](data-entry.md#第一次輸入與第二次輸入)
   - [輸入欄位](data-entry.md#輸入欄位)
   - [資料輸入驗證](data-entry-validation.md)
   - [資料比對](data-entry.md#資料比對)
5. [資料處理](data-processing.md)（選配、限管理員）
   - [資料匯入大表](data-processing.md#資料匯入大表)
   - [資料修改（待做）](data-processing.md#資料修改待做)
6. [資料檢視](data-viewer.md)
7. [資料下載](data-download.md)（具有死亡率工作項目權限者）
8. [程式維護對照](technical-maintenance.md)

## 系統範圍

- 主要資料庫：`fs_mortality`。
- 資料輸入採兩次獨立輸入與比對；資料處理限管理員，資料下載依工作項目權限開放。
- 紀錄紙採共用格式，不需要為各 census 分別建立說明文件；系統依下一次調查資料產生檔案。
- 資料上傳頁籤與既有匯入功能保留；目前基本上不會有新的上傳資料。
- [資料上傳說明](data-upload.md)記錄既有匯入流程，供維運查核及必要時使用。
- 調查包含樹木存活狀態、死亡模式、DBH、健康指標與備註。

## 待辦事項

- [ ] [資料字典](data-dictionary.md#查核事項與待確認)有待確認事項。
- [ ] [資料輸入](data-entry.md#待辦事項)、[資料檢視](data-viewer.md#待辦事項)、[資料處理](data-processing.md#待辦事項)、[資料下載](data-download.md#待辦事項)有待辦事項。
- [ ] 將雙次資料比對抽成可設定配對鍵、完成條件、排除資料、比對欄位及正規化規則的共用元件；死亡率只提供 `stemid`、Status 完成條件與專屬欄位設定，並同步評估福山小苗、GEO-TREES 及其他樣區的套用方式。
- [ ] 完成正式死亡率資料的「資料修改」管理介面，包括欄位白名單、後端驗證、異動原因、修改前後紀錄、備份、刪除限制及回復程序。
