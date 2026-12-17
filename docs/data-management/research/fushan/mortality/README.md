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

- [ ] 檢查[資料字典](data-dictionary.md)的資料結構問題，確認後再決定是否修正：
  - 歷史正式 `status` 有現行代碼外的 `NA`、`3`、`-`。
  - 歷史正式值超出現行範圍：`branches` 385、`illumination` 12／21／30／34／44、`wounded_stem` 15、`liana` 1／2，`leaning` 亦有 10–150 以外的值；依原始調查紀錄確認，不自行正規化。
  - 歷史 `living_length` 的 -1 是否表示缺量。
  - 量測單位與定義：`dbh`、`living_length`、背景座標 `x`／`y` 的單位，`leaning` 角度基準，`liana` 與健康欄位的完整代碼釋義。
  - 跨表欄位長度不一致：`data_batch_3`／`import_stage` 的 `stemid`、`map` 為 varchar(20)，`data_batch_3.csp` 為 varchar(20)，工作表與正式表為 varchar(50)；`import_stage` 的 `status`、`mode` 為 varchar(10)，短於工作表與正式表。
  - `import_stage.team_id` 為有號 bigint，`teams.id` 為 bigint unsigned。
  - `record1`／`record2` 沒有 census＋stemid 唯一鍵，是否需要補上。
  - `comment_options.code` 可為 NULL 的標準選項是否需補代碼。
  - `tree_individuals_base` 的用途及保存政策。
- [ ] 將資料輸入頁內嵌的 Handsontable 建立、draft、分頁、儲存狀態及錯誤定位程式，改接共用 `data-entry/handsontable` Blade 元件與 `data-entry-grid.js`；保留死亡率專屬的欄位、調查團隊、備註及驗證規則。
- [ ] 將雙次資料比對抽成可設定配對鍵、完成條件、排除資料、比對欄位及正規化規則的共用元件；死亡率只提供 `stemid`、Status 完成條件與專屬欄位設定，並同步評估福山小苗、GEO-TREES 及其他樣區的套用方式。
- [ ] 完成正式死亡率資料的「資料修改」管理介面，包括欄位白名單、後端驗證、異動原因、修改前後紀錄、備份、刪除限制及回復程序。
- [ ] 核對資料檢視是否要補用共用摘要、排序表頭與樣式 partial；若死亡率維持固定排序，應在共用規格與程式維護對照中明確標示為工作項目差異。
- [ ] 共用元件改造完成後，更新[程式維護對照](technical-maintenance.md)，並回歸測試第一次輸入、第二次輸入、備註、調查團隊、資料比對、篩選及分頁。
- [ ] 補上資料匯入大表、資料更正及備註整理的稽核與回復程序。
- [ ] 在下載說明中明確區分空白、0、不適用與未調查。
