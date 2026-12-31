# 福山種子雨資料字典

> 文件維護日期：2026-12-21

本文件列出福山種子雨各資料表的欄位、型態、鍵值、關聯、空值、預設值與用途。資料流、類別 Code 及工作流程見[資料說明](data-spec.md)。

依本機 `fs_seeds`（connection `mysql2`）實際結構整理，2026-12-17 以 `SHOW CREATE TABLE`、索引及外鍵唯讀查核；只記錄資料結構，不記錄筆數與值分布，正式環境須另行核對。「空值／預設」欄 NN 為 NOT NULL，N 為可為 NULL；未註明預設者無預設。標示「待確認」者為依據不足，或與規格、程式不符的項目，列於「查核事項與待確認」，不作為資料修正依據。

## 資料表總覽

| 分類 | 資料表 | 引擎 | 單位／鍵 | 程式使用 |
| --- | --- | --- | --- | --- |
| 正式 | `fulldata` | InnoDB | census＋Trap＋csp＋code 分類資料，無該組合唯一鍵 | `FsSeedsFulldata` |
| 備份 | `fulldata_code78_backup` | InnoDB | 2026-12-17 自 `fulldata` 移出的 code 7、8，結構同 `fulldata`，程式不讀寫 | 無 |
| 設定 | `dateinfo` | InnoDB | 調查期次；`census` 唯一，無主鍵 | `FsSeedsDateinfo` |
| 工作 | `record1` | InnoDB | 未結案期次的分類輸入；匯入大表後唯讀保留，結案後依 census 刪除 | `FsSeedsRecord1` |
| 紀錄 | `review_items` | InnoDB | 檢查事項、補件與審查事件 | `FsSeedsReviewItem` |
| 紀錄 | `census_files` | InnoDB | 期次掃描檔及審核照片 | `FsSeedsCensusFile` |
| 設定 | `splist` | MyISAM | 種子雨物種設定 | `FsSeedsSplist` |
| 紀錄 | `fixlog` | MyISAM | 正式資料簡要異動紀錄 | `FsSeedsFixlog` |
| 設定 | `unknown` | MyISAM | UNKNOWN 名稱與描述 | `FsSeedsUnk` |
| 設定 | `unkphoto` | MyISAM | UNKNOWN 照片 | `FsSeedsUnkPhoto` |
| 停用 | `record2` | MyISAM | 舊第二次輸入表，無主鍵 | 現未使用 |
| 備份 | `fulldata_back` | MyISAM | 正式資料備份，census 2～1075 | 程式未使用 |
| 備份 | `fulldata_back2` | MyISAM | 正式資料備份，census 2～1107 | 程式未使用 |

字元集：`review_items`、`census_files` 為 utf8mb4，其餘為 utf8mb3。

## 關聯

```text
dateinfo.census 1 ─── n record1.census               FK seed_record_census_foreign（ON DELETE RESTRICT／ON UPDATE NO ACTION）
dateinfo.census 1 ─── n review_items.census          FK review_items_census_foreign（ON DELETE RESTRICT／ON UPDATE NO ACTION）
dateinfo.census 1 ─── n census_files.census          FK census_files_census_foreign（ON DELETE RESTRICT／ON UPDATE NO ACTION）
dateinfo.census 1 ─── n fulldata.census              以值對應，無 FK
review_items.id 1 ─── n census_files.review_item_id  FK census_files_review_item_id_foreign（ON DELETE CASCADE／ON UPDATE NO ACTION）
review_items.record1_id     ──→ record1.id           無 FK；結案後工作列已刪除
review_items.row_uuid       ──→ record1／fulldata.row_uuid  無 FK；結案前後的同列識別
splist.csp                  ──→ record1／fulldata.csp      以中文名對應，無 FK
unknown.unkname 1 ─── n unkphoto.unkname             以值對應，無 FK
```

各表均無軟刪除欄位；`record1.admin_deleted` 是審核用的刪除標記。

## `fulldata`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 正式列 id，不沿用工作表 id |
| `row_uuid` | char(36) | N | UNIQUE | 沿用 `record1.row_uuid`；歷史資料與系統補入的 `nothing` 為 NULL |
| `census` | int | NN | 索引 | 調查期次 |
| `trap` | char(3) | NN | 索引 | 種子網編號，三碼 001～107，沒有 042；各期網數見[調查單位](data-spec.md#調查單位) |
| `csp` | char(50) | NN | | 種類中文調查名稱；該網無資料為 `nothing` |
| `sp` | char(10) | NN | | 物種代碼，依 `csp` 由名錄帶入；查無為空字串，`nothing` 為 `NOTHING` |
| `identified` | char(1) | NN | | 是否已鑑定 Y／N |
| `code` | int | NN | | 類別 1～6，見[類別 Code](data-spec.md#類別-code)；`0` 專用於 `nothing`。歷史資料的 7、8 已移至 `fulldata_code78_backup`，見[資料修復紀錄](data-corrections.md#規格外的-code-78) |
| `count` | int | NN | | 該類別材料數量；`nothing` 為 0 |
| `seeds` | char(50) | NN | | 種子數，字串；數值、`NA` 或空字串 |
| `viability` | char(50) | NN | | 有活性的種子數，字串；數值、`NA` 或空字串 |
| `fragments` | char(5) | NN | | Code 3 碎片數，字串；數值、`NA` 或空字串 |
| `sex` | char(2) | NN | | 花性別 F／M／MF；不適用為空字串，歷史資料有 `NA` |
| `identifier` | char(20) | NN | | 鑑定者 |
| `note` | varchar(255) | NN | | 備註，無內容為空字串 |
| `checknote` | varchar(255) | NN | | 自動檢查訊息 |
| `updated_id` | char(20) | NN | | 最後更新者；結案匯入為結案管理員 |
| `updated_at` | char(100) | NN | | 最後更新時間字串 |

census＋trap＋csp＋code 依規則不可重複，由程式驗證，資料表無唯一鍵。歷史資料的同組合多列已於 2026-12 查核與修復，見[資料修復紀錄](data-corrections.md)。

匯入時各欄來源見[匯入正式大表](data-import.md#欄位轉換)。

## `dateinfo`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `census` | int | NN | UNIQUE | 調查期次 |
| `date` | char(10) | NN | | 實際收集日期 `YYYY-MM-DD` |
| `date1` | char(10) | NN | | 歸屬年月第一日 |
| `year`、`month` | int | NN | | 歸屬年、月，見[歸屬算法](survey-date-assignment.md) |
| `period` | int | NN | | 以 9 月為起點的年度序號 |
| `note` | char(100) | NN | | 期次備註 |
| `workers` | varchar(255) | NN | | 調查人員，以逗號加空格分隔 |
| `status` | char(50) | NN | | `in_progress` 輸入中（排在目前輸入期次之後者畫面顯示「待輸入」）、`pending_review` 已送審、`imported_pending` 已匯入，待結案、`imported` 已結案、`not_surveyed` 未調查 |
| `review_started` | tinyint(1) | NN，預設 0 | | 是否已開始管理員審核 |
| `scan_status` | varchar(32) | NN，預設 `missing` | | 掃描檔狀態 `missing`／`uploaded`／`update_required`／`reuploaded`／`confirmed`；歷史已匯入期次多為 `missing` |
| `scan_uploaded_at` | datetime | N | | 掃描檔上傳時間 |
| `updated_id` | char(20) | NN | | 最後更新者 |
| `updated_at` | char(200) | NN | | 最後更新時間字串 |

## `record1`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 工作列 id |
| `row_uuid` | char(36) | N | UNIQUE | 列識別碼，結案後帶入 `fulldata` |
| `census` | int | NN | FK；複合索引 census＋trap＋csp＋code | 調查期次 |
| `trap` | char(3) | NN | 複合索引 | 種子網編號，三碼 |
| `csp` | char(50) | NN | 複合索引 | 種類中文調查名稱 |
| `code` | int | NN | 複合索引 | 類別 1～6 |
| `count` | int | NN | | 材料數量 |
| `seeds`、`viability` | char(50) | NN | | 種子數、有活性種子數，字串 |
| `fragments` | char(5) | NN | | 碎片數，字串 |
| `sex` | char(2) | NN | | 花性別 |
| `identifier` | char(20) | NN | | 鑑定者 |
| `note` | varchar(255) | NN | | 備註 |
| `checknote` | varchar(255) | NN | | 逐列驗證訊息 |
| `admin_modified` | tinyint(1) | NN，預設 0 | | 送審後經管理員修改 |
| `admin_deleted` | tinyint(1) | NN，預設 0 | | 審核標記刪除，不匯入正式表 |
| `updated_id` | char(20) | NN | | 最後更新者 |
| `updated_at` | char(200) | NN | | 最後更新時間字串 |

無 `sp`、`identified` 欄，結案匯入時由名錄帶入。複合索引非唯一，重複列可先儲存，於送審與結案前阻擋。

## `review_items`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `census` | int | NN | FK；索引 census＋status、census＋row_uuid | 調查期次 |
| `record1_id` | int unsigned | N | | 建立時對應的工作列 id |
| `row_uuid` | char(36) | N | 複合索引 | 對應資料列識別碼 |
| `trap` | varchar(8) | N | | 對應列的種子網 |
| `csp` | varchar(100) | N | | 對應列的種類 |
| `code` | varchar(8) | N | | 對應列的類別 |
| `source` | varchar(16) | NN，預設 `automatic` | | 來源：`automatic` 系統檢查、`admin` 管理員 |
| `event_type` | varchar(32) | NN，預設 `automatic_check` | | 事件類型，如 `automatic_check`、`admin_change`、`admin_delete`、`admin_sample_request` |
| `new_to_trap` | tinyint(1) | NN，預設 0 | | 該物種未曾出現在此 Trap |
| `out_of_season` | tinyint(1) | NN，預設 0 | | 歷年同月份無花或果實／種子紀錄 |
| `uncertain_species` | tinyint(1) | NN，預設 0 | | `UNK` 開頭或不在種類名單 |
| `viability_outlier` | tinyint(1) | NN，預設 0 | | 此筆活性率（種子數 ≥ 10）偏離物種歷史加權活性率 |
| `description` | text | N | | 檢查原因或事件說明；`admin_delete` 為「刪除原因：」加管理員填寫的原因 |
| `before_data`、`after_data` | json | N | | 管理員異動前、後的列內容 |
| `status` | varchar(32) | NN，預設 `pending` | 複合索引 | 處理狀態，如 `pending`、`needs_supplement`、`confirmed`；匯入大表前，標籤照片項目以外須全部 `confirmed`；結案前須全部 `confirmed` |
| `response` | text | N | | 回覆內容 |
| `requires_species_photo` | tinyint(1) | NN，預設 0 | | 要求補樣本照片 |
| `requires_label_photo` | tinyint(1) | NN，預設 0 | | 要求補標籤照片 |
| `requires_paper_update` | tinyint(1) | NN，預設 0 | | 管理員修改需調查者更正紙本並重新上傳掃描檔；管理員新增／修改／刪除事件建立時為 1，標為「輸入錯誤，紙本無需更正」後為 0 |
| `supplement_requested_at` | datetime | N | | 要求補件時間 |
| `responded_by`、`responded_at` | varchar(100)、datetime | N | | 補件者與時間 |
| `created_by` | varchar(100) | N | | 建立者 |
| `confirmed_by`、`confirmed_at` | varchar(100)、datetime | N | | 確認者與時間 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

檢查條件見[自動檢查事項](review-workflow.md#自動檢查事項)。

## `census_files`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `census` | int | NN | FK；索引 census＋file_type | 調查期次 |
| `review_item_id` | bigint unsigned | N | FK；索引 review_item_id＋file_type | 照片所屬審核事項 |
| `file_type` | varchar(32) | NN | 複合索引 | `survey_scan` 掃描 PDF、`species_photo` 物種確認照、`label_photo` 標籤照 |
| `original_filename` | varchar(255) | NN | | 上傳時檔名 |
| `storage_path` | varchar(255) | NN | | 檔案相對路徑，見[資料表與用途](data-spec.md#資料表與用途) |
| `mime_type` | varchar(120) | N | | MIME 類型 |
| `file_size` | bigint unsigned | N | | 檔案大小（bytes） |
| `note` | text | N | | 備註 |
| `uploaded_by` | varchar(100) | N | | 上傳者 |
| `uploaded_at` | datetime | NN | | 上傳時間 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## `splist`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `csp` | char(50) | NN | 無索引 | 種類中文名；無唯一鍵 |
| `sp` | char(10) | NN | | 物種代碼 |
| `identified` | char(2) | NN | | 是否已鑑定 Y／N |
| `size` | char(2) | NN | | 種子大小：`B` 大種子、`S` 小種子（影響 seeds／viability 驗證）；歷史資料有 `NA` |
| `fruiting_ht` | char(1) | N | | 結果高度，以種子網高度（離地約 75 cm）為界：A＝高於種子網，B＝低於種子網 |
| `updated_id` | char(20) | NN | | 最後更新者 |
| `updated_at` | char(100) | NN | | 最後更新時間字串 |

## `fixlog`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `type` | char(10) | NN | | `insert`／`update`／`delete` |
| `census` | int | NN | | 受影響期次 |
| `descript` | varchar(255) | NN | | 異動摘要，範圍見[異動紀錄與回復限制](data-processing.md#異動紀錄與回復限制) |
| `updated_id` | char(20) | NN | | 操作者 |
| `updated_at` | char(50) | NN | | 操作時間字串 |

## `unknown`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `unkname` | char(10) | NN | 索引（非唯一） | UNKNOWN 名稱，由程式阻擋重複 |
| `des` | varchar(255) | NN | | 描述 |
| `updated_id` | char(10) | NN | | 最後更新者 |
| `updated_at` | char(50) | NN | | 最後更新時間字串 |

## `unkphoto`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `unkname` | char(10) | NN | 索引 | 所屬 UNKNOWN 名稱 |
| `code` | int | NN | | 照片材料的類別 Code |
| `censustime` | date | NN | | 照片對應的調查時間 |
| `filename` | char(50) | NN | | 照片檔名 |
| `des` | varchar(255) | NN | | 說明 |
| `photoby` | char(10) | NN | | 拍攝者 |
| `uploaded_id`、`uploaded_at` | char(10)、char(50) | NN | | 上傳者與時間字串 |
| `updated_id`、`updated_at` | char(10)、char(50) | NN | | 最後更新者與時間字串 |

## 停用、備份及未使用資料表

- `record2`：舊第二次輸入表，現未使用（種子雨為單次輸入）。欄位近似 `record1`，但無 `row_uuid`、`checknote`、`admin_*`；`fragments` 為 int、`sex` 為 char(1)、`updated_at` 為 char(20)，`id` 僅有一般索引。
- `fulldata_back`、`fulldata_back2`：`fulldata` 的備份資料，不供程式讀寫。兩表結構相同，與現行 `fulldata` 相比無 `row_uuid`、`checknote`，`identified` 為 char(50)，更新者欄名為 `update_id`，`updated_at` 為 char(200)。
