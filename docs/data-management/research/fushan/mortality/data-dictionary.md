# 福山死亡率調查資料字典

> 文件維護日期：2026-12-17

本文件列出福山死亡率調查資料表的欄位、型態、鍵值、關聯、空值、預設值與用途。長期模型與操作規則見[資料說明](data-spec.md)。

依本機 `fs_mortality`（connection `fs_mortality`）實際結構整理，2026-12-17 以 `SHOW CREATE TABLE`、索引及外鍵唯讀查核，並比對現有程式與文件；只記錄資料結構，不記錄筆數與值分布，正式環境須另行核對。「空值／預設」欄 NN 為 NOT NULL，N 為可為 NULL；未註明預設者無預設。標示「待確認」者為依據不足，或與規格、程式不符的項目，列於「查核事項與待確認」，不作為資料修正依據。

## 資料表總覽

| 分類 | 資料表 | 引擎 | 單位／鍵 | 程式使用 |
| --- | --- | --- | --- | --- |
| 設定 | `censuses` | InnoDB | 調查期次；census 唯一 | `FsMortality\Census` |
| 正式 | `tree_individuals` | InnoDB | 枝幹；stemid 唯一 | `FsMortality\TreeIndividual` |
| 正式 | `census_records` | InnoDB | stemid＋census 唯一 | `FsMortality\CensusRecord` |
| 正式 | `census_record_comments` | InnoDB | 一筆正式紀錄可有多項備註 | `FsMortality\CensusRecordComment` |
| 設定 | `comment_options` | InnoDB | 標準備註選項；code 可空且唯一 | `FsMortality\CommentOption` |
| 紀錄 | `stem_corrections` | InnoDB | 個體背景更正紀錄 | `FsMortality\StemCorrection` |
| 設定 | `people` | InnoDB | 調查人員 id | `FsMortality\Person` |
| 正式 | `teams` | InnoDB | 團隊 id；隸屬 census | `FsMortality\Team` |
| 正式 | `team_members` | InnoDB | team_id＋person_id 唯一 | `FsMortality\TeamMember` |
| 來源 | `data_batch_3` | InnoDB | 調查批次 3 名單；stemid 非唯一索引 | `MortalityController`、紀錄紙及工作表初始化 |
| 工作 | `record1` | InnoDB | 第一份獨立輸入；無 census＋stemid 唯一鍵 | `FsMortality\Record1` |
| 工作 | `record2` | InnoDB | 第二份獨立輸入；無 census＋stemid 唯一鍵 | `FsMortality\Record2` |
| 中介 | `import_stage` | InnoDB | 原始歷史調查暫存與整理 | `FsMortality\ImportStage`、`MortalityController` |
| 原始 | `import_stage_2017` | InnoDB | 2017 年度原始調查資料；無 FK | 目前程式未引用 |
| 原始 | `import_stage_2018` | InnoDB | 2018 年度原始調查資料；無 FK | 目前程式未引用 |
| 原始 | `import_stage_2019` | InnoDB | 2019 年度原始調查資料；無 FK | 目前程式未引用 |
| 原始 | `import_stage_2020` | InnoDB | 2020 年度原始調查資料；無 FK | 目前程式未引用 |
| 原始 | `import_stage_2021` | InnoDB | 2021 年度原始調查資料；無 FK | 目前程式未引用 |
| 原始 | `import_stage_2022` | InnoDB | 2022 年度原始調查資料；無 FK | 目前程式未引用 |
| 原始 | `import_stage_2023` | InnoDB | 2023 年度原始調查資料；無 FK | 目前程式未引用 |
| 原始 | `import_stage_2024` | InnoDB | 2024 年度原始調查資料；無 FK | 目前程式未引用 |
| 備份 | `record_2025` | InnoDB | 2025 年第二次輸入備份 | `MortalityImport::backupRecord2AndClearWorkTables()` |
| 待確認 | `tree_individuals_base` | InnoDB | 簡化前個體背景結構；stemid 唯一 | 目前程式未引用；是否歷史備份待確認 |

字元集：全部為 utf8mb4。

## 關聯

```text
censuses.census         1 ─── n census_records.census            FK census_records_census_foreign（ON DELETE RESTRICT／ON UPDATE CASCADE）
tree_individuals.stemid 1 ─── n census_records.stemid            FK census_records_stemid_foreign（ON DELETE RESTRICT／ON UPDATE CASCADE）
teams.id                1 ─── n census_records.team_id           FK census_records_team_id_foreign（ON DELETE RESTRICT／ON UPDATE CASCADE）
census_records.id       1 ─── n census_record_comments.census_record_id   FK census_record_comments_census_record_id_foreign（ON DELETE CASCADE／ON UPDATE NO ACTION）
comment_options.id      1 ─── n census_record_comments.comment_option_id  FK census_record_comments_comment_option_id_foreign（ON DELETE SET NULL／ON UPDATE NO ACTION）
census_records.id       1 ─── n stem_corrections.census_record_id FK stem_corrections_census_record_id_foreign（ON DELETE SET NULL／ON UPDATE CASCADE）
tree_individuals.stemid 1 ─── n stem_corrections.stemid           FK stem_corrections_stemid_foreign（ON DELETE RESTRICT／ON UPDATE CASCADE）
censuses.census         1 ─── n teams.census                      FK teams_census_foreign（ON DELETE RESTRICT／ON UPDATE CASCADE）
people.id               1 ─── n team_members.person_id            FK team_members_person_id_foreign（ON DELETE CASCADE／ON UPDATE NO ACTION）
teams.id                1 ─── n team_members.team_id              FK team_members_team_id_foreign（ON DELETE CASCADE／ON UPDATE NO ACTION）
censuses.census         1 ─── n record1／record2.census           FK record_1_census_foreign／record_2_census_foreign（ON DELETE RESTRICT／ON UPDATE CASCADE）
tree_individuals.stemid 1 ─── n record1／record2.stemid           FK record_1_stemid_foreign／record_2_stemid_foreign（ON DELETE RESTRICT／ON UPDATE CASCADE）
teams.id                1 ─── n record1／record2.team_id          FK record_1_team_id_foreign／record_2_team_id_foreign（ON DELETE RESTRICT／ON UPDATE CASCADE）
data_batch_3.stemid ──→ record1／record2.stemid                  工作表初始化名單，以值對應，無 FK
import_stage.stemid ──→ tree_individuals／census_records.stemid  歷史調查整理後匯入，以值對應，無 FK
import_stage.people ──→ people／teams／team_members              調查人員文字整理後寫入，無 FK
censuses.data_batch ──→ data_batch_{批次} 表名                   程式組成表名，無 FK
censuses.dbh_census ──→ censuses.census                         文字參考期次，無 FK
```
`data_batch_3` 與 `import_stage` 本身無 FK；`created_by`／`updated_by` 為帳號字串，無中央帳號 FK。

各表均無 `deleted_at`，現有研究 Model 亦未使用 `SoftDeletes`。

## `censuses`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `census` | int | NN | UNIQUE | 調查期次 |
| `survey_year` | varchar(50) | NN |  | 調查年度字串 |
| `has_dbh` | tinyint(1) | NN |  | 本期是否量測 DBH；1 是、0 否 |
| `dbh_census` | varchar(50) | N，預設 NULL |  | 不量測 DBH 時的參考 census（文字）；非 FK |
| `data_batch` | int | NN |  | 名單批次編號，供程式組成 data_batch_{批次} 表名 |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |

## `tree_individuals`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `stemid` | varchar(50) | NN | UNIQUE | 枝幹識別碼 |
| `is_active` | tinyint(1) | NN，預設 `1` | 索引 | 是否啟用；1 為啟用、0 為停用 |
| `note` | text | N，預設 NULL |  | 備註 |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |

## `census_records`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `map` | varchar(50) | N，預設 NULL |  | 調查地圖／分組名稱 |
| `stemid` | varchar(50) | NN | UNIQUE（stemid＋census）、索引、FK | 枝幹識別碼 |
| `census` | int | NN | UNIQUE（stemid＋census）、索引、FK | 調查期次 |
| `date` | date | NN |  | 調查日期 |
| `dbh` | decimal(6,2) | N，預設 NULL |  | 胸徑；正式匯入取工作表 dbh2，無量測期依 dbh_census 回填；量測單位待確認 |
| `status` | varchar(20) | NN |  | 現行 OK／A／D／X／NF；歷史值待檢查，見[查核事項與待確認](#查核事項與待確認) |
| `mode` | varchar(50) | N，預設 NULL |  | 生長／死亡模式；合法組合見[資料輸入驗證](data-entry-validation.md) |
| `living_length` | decimal(6,2) | N，預設 NULL |  | 存活枝幹長度；量測單位待確認；-1 是否表示缺量待確認，不等同 0 或 NULL |
| `branches` | int | N，預設 NULL |  | 枝條保留比例；現行輸入範圍 0–100 |
| `illumination` | int | N，預設 NULL |  | 受光等級；現行範圍 0–5 |
| `leaning` | int | N，預設 NULL |  | 傾斜程度；現行範圍 10–150，角度基準待確認 |
| `liana` | varchar(50) | N，預設 NULL |  | 藤本狀態；現行 L／S／LS，代碼釋義待確認 |
| `fungi` | tinyint(1) | N，預設 NULL |  | 真菌紀錄；1 表示有紀錄，NULL 不直接視為 0 |
| `wounded_stem` | tinyint | N，預設 NULL |  | 樹幹受傷等級；現行 1–3 |
| `deformity` | tinyint | N，預設 NULL |  | 畸形等級；現行 1–3 |
| `rotten` | tinyint | N，預設 NULL |  | 腐朽等級；現行 1–3 |
| `leaves` | int | N，預設 NULL |  | 葉量比例；現行範圍 0–100 |
| `leaf_damage` | tinyint(1) | N，預設 NULL |  | 葉片受損紀錄；1 表示有紀錄 |
| `team_id` | bigint unsigned | NN | 索引、FK | 調查團隊 id |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |
| `created_by` | varchar(50) | N，預設 NULL |  | 建立者帳號 |
| `updated_by` | varchar(50) | N，預設 NULL |  | 最後更新者帳號 |

## `census_record_comments`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `census_record_id` | bigint unsigned | NN | 索引、FK | 所屬正式調查紀錄 id |
| `comment_option_id` | bigint unsigned | N，預設 NULL | 索引、FK | 標準備註選項 id；選項刪除時設為 NULL |
| `sort_order` | int | N，預設 NULL |  | 顯示／紀錄排序 |
| `comment_other` | text | N，預設 NULL |  | 其他或補充備註文字 |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |

## `comment_options`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `code` | varchar(50) | N，預設 NULL | UNIQUE | 標準備註機器代碼；非量測 Code；可為 NULL |
| `comment_zh` | varchar(255) | NN |  | 備註中文內容 |
| `comment_en` | varchar(255) | NN |  | 備註英文內容 |
| `category` | varchar(50) | N，預設 NULL |  | 備註分類 |
| `is_active` | tinyint(1) | NN，預設 `1` |  | 是否啟用；1 為啟用、0 為停用 |
| `sort_order` | int | NN，預設 `0` |  | 顯示／紀錄排序 |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |

## `stem_corrections`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `stemid` | varchar(50) | NN | 索引、FK | 枝幹識別碼 |
| `census_record_id` | bigint unsigned | N，預設 NULL | 索引、FK | 相關正式紀錄 id，可為 NULL |
| `correction_type` | varchar(50) | NN |  | 更正類型，由欄位名稱分類，如 species、other |
| `field_name` | varchar(50) | NN |  | 需更正欄位名稱，如 csp、other |
| `old_value` | text | N，預設 NULL |  | 修改前值，文字保存 |
| `new_value` | text | N，預設 NULL |  | 修改後值，文字保存 |
| `description` | text | N，預設 NULL |  | 更正原因／描述 |
| `status` | varchar(20) | NN，預設 `pending` |  | 更正處理狀態；pending 表示尚未套用 |
| `applied_at` | timestamp | N，預設 NULL |  | 實際套用更正的時間；待處理時可空 |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |
| `created_by` | varchar(50) | N，預設 NULL |  | 建立者帳號 |
| `updated_by` | varchar(50) | N，預設 NULL |  | 最後更新者帳號 |

## `people`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `name` | varchar(100) | NN |  | 調查人員姓名（不是網站登入帳號） |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |

## `teams`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `census` | int | NN | 索引、FK | 調查期次 |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |

## `team_members`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `team_id` | bigint unsigned | NN | UNIQUE（team_id＋person_id）、FK | 調查團隊 id |
| `person_id` | bigint unsigned | NN | UNIQUE（team_id＋person_id）、索引、FK | 調查人員 id |
| `role` | varchar(50) | N，預設 NULL |  | 團隊內角色文字；未定義完整代碼表 |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |

## `data_batch_3`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `map_sort` | int | NN |  | 原名單區段排序；來源連續空白分隔列只增加一次 |
| `map` | varchar(20) | N，預設 NULL |  | 調查地圖／分組名稱 |
| `q20` | varchar(20) | N，預設 NULL |  | 20×20 樣方原始標記 |
| `q10` | varchar(20) | N，預設 NULL |  | 10×10 子樣區原始標記 |
| `qx` | varchar(20) | N，預設 NULL |  | 樣方 X 編號 |
| `qy` | varchar(20) | N，預設 NULL |  | 樣方 Y 編號 |
| `subqx` | varchar(20) | N，預設 NULL |  | 子樣區 X 編號 |
| `subqy` | varchar(20) | N，預設 NULL |  | 子樣區 Y 編號 |
| `stemid` | varchar(20) | N，預設 NULL | 索引 | 枝幹識別碼 |
| `csp` | varchar(20) | N，預設 NULL | 索引 | 調查使用的中文物種名稱 |
| `x` | varchar(20) | N，預設 NULL |  | 背景 X 座標；座標單位待確認 |
| `y` | varchar(20) | N，預設 NULL |  | 背景 Y 座標；座標單位待確認 |
| `dbh1` | varchar(20) | N，預設 NULL |  | 名單中的前次 DBH；原始文字保存 |
| `created_at` | timestamp | N，預設 `CURRENT_TIMESTAMP` |  | 建立時間 |

## `record1`／`record2`

兩表欄位、型態、預設與索引組合相同，索引／外鍵名稱分別使用 `record_1_*`、`record_2_*`；各自獨立儲存。以下以 `record1` 列出。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `map_sort` | int | NN | 索引 | 原名單區段排序；來源連續空白分隔列只增加一次 |
| `census` | int | NN | 索引、FK | 調查期次 |
| `map` | varchar(50) | NN |  | 調查地圖／分組名稱 |
| `q20` | varchar(20) | NN |  | 20×20 樣方原始標記 |
| `q10` | varchar(20) | NN |  | 10×10 子樣區原始標記 |
| `qx` | int | NN | 索引（qx＋qy） | 樣方 X 編號 |
| `qy` | int | NN | 索引（qx＋qy） | 樣方 Y 編號 |
| `subqx` | int | NN | 索引（subqx＋subqy） | 子樣區 X 編號 |
| `subqy` | int | NN | 索引（subqx＋subqy） | 子樣區 Y 編號 |
| `stemid` | varchar(50) | NN | 索引、FK | 枝幹識別碼 |
| `csp` | varchar(50) | NN |  | 調查使用的中文物種名稱 |
| `x` | decimal(6,2) | NN |  | 背景 X 座標；座標單位待確認 |
| `y` | decimal(6,2) | NN |  | 背景 Y 座標；座標單位待確認 |
| `dbh1` | decimal(6,2) | N，預設 NULL |  | 前次胸徑背景值；由初始化流程帶入 |
| `dbh2` | decimal(6,2) | N，預設 NULL |  | 本次胸徑；只在本期設定量測 DBH 時輸入 |
| `status` | varchar(20) | N，預設 NULL |  | 未輸入可為 NULL；完成後使用現行 OK／A／D／X／NF |
| `mode` | varchar(50) | N，預設 NULL |  | 生長／死亡模式；合法組合見[資料輸入驗證](data-entry-validation.md) |
| `living_length` | decimal(6,2) | N，預設 NULL |  | 存活枝幹長度；量測單位待確認；-1 是否表示缺量待確認，不等同 0 或 NULL |
| `branches` | int | N，預設 NULL |  | 枝條保留比例；現行輸入範圍 0–100 |
| `illumination` | int | N，預設 NULL |  | 受光等級；現行範圍 0–5 |
| `leaning` | int | N，預設 NULL |  | 傾斜程度；現行範圍 10–150，角度基準待確認 |
| `liana` | varchar(50) | N，預設 NULL |  | 藤本狀態；現行 L／S／LS，代碼釋義待確認 |
| `fungi` | tinyint(1) | N，預設 NULL |  | 真菌紀錄；1 表示有紀錄，NULL 不直接視為 0 |
| `wounded_stem` | tinyint | N，預設 NULL |  | 樹幹受傷等級；現行 1–3 |
| `deformity` | tinyint | N，預設 NULL |  | 畸形等級；現行 1–3 |
| `rotten` | tinyint | N，預設 NULL |  | 腐朽等級；現行 1–3 |
| `leaves` | int | N，預設 NULL |  | 葉量比例；現行範圍 0–100 |
| `leaf_damage` | tinyint(1) | N，預設 NULL |  | 葉片受損紀錄；1 表示有紀錄 |
| `comments_json` | json | N，預設 NULL |  | 標準備註與補充文字 JSON；匯入後拆入 census_record_comments |
| `stem_corrections_json` | json | N，預設 NULL |  | 背景更正 JSON；匯入後寫入 stem_corrections |
| `date` | date | N，預設 NULL |  | 調查日期 |
| `team_id` | bigint unsigned | N，預設 NULL | 索引、FK | 調查團隊 id |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |
| `created_by` | varchar(50) | N，預設 NULL |  | 建立者帳號 |
| `updated_by` | varchar(50) | N，預設 NULL |  | 最後更新者帳號 |

## `import_stage`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `map` | varchar(20) | N，預設 NULL |  | 調查地圖／分組名稱 |
| `q20` | varchar(20) | N，預設 NULL |  | 20×20 樣方原始標記 |
| `q10` | varchar(20) | N，預設 NULL |  | 10×10 子樣區原始標記 |
| `qx` | varchar(20) | N，預設 NULL |  | 樣方 X 編號 |
| `qy` | varchar(20) | N，預設 NULL |  | 樣方 Y 編號 |
| `subqx` | varchar(20) | N，預設 NULL |  | 子樣區 X 編號 |
| `subqy` | varchar(20) | N，預設 NULL |  | 子樣區 Y 編號 |
| `stemid` | varchar(20) | N，預設 NULL | 索引 | 枝幹識別碼 |
| `sp` | varchar(20) | N，預設 NULL | 索引 | 來源物種名稱；轉入工作／顯示欄位前需依整理流程核對 |
| `x` | varchar(20) | N，預設 NULL |  | 背景 X 座標；座標單位待確認 |
| `y` | varchar(20) | N，預設 NULL |  | 背景 Y 座標；座標單位待確認 |
| `dbh1` | varchar(20) | N，預設 NULL |  | 前次 DBH 原始文字 |
| `dbh2` | varchar(20) | N，預設 NULL |  | 本次 DBH 原始文字 |
| `status` | varchar(10) | N，預設 NULL |  | 調查狀態；代碼依研究說明 |
| `mode` | varchar(10) | N，預設 NULL |  | 生長／死亡模式；合法組合見[資料輸入驗證](data-entry-validation.md) |
| `living_length` | varchar(20) | N，預設 NULL |  | 存活枝幹長度；量測單位待確認；-1 是否表示缺量待確認，不等同 0 或 NULL |
| `branches` | varchar(20) | N，預設 NULL |  | 枝條保留比例；現行輸入範圍 0–100 |
| `illumination` | varchar(20) | N，預設 NULL |  | 受光等級；現行範圍 0–5 |
| `leaning` | varchar(20) | N，預設 NULL |  | 傾斜程度；現行範圍 10–150，角度基準待確認 |
| `liana` | varchar(20) | N，預設 NULL |  | 藤本狀態；現行 L／S／LS，代碼釋義待確認 |
| `fungi` | varchar(20) | N，預設 NULL |  | 真菌紀錄；1 表示有紀錄，NULL 不直接視為 0 |
| `wounded_stem` | varchar(20) | N，預設 NULL |  | 樹幹受傷等級；現行 1–3 |
| `deformity` | varchar(20) | N，預設 NULL |  | 畸形等級；現行 1–3 |
| `rotten` | varchar(20) | N，預設 NULL |  | 腐朽等級；現行 1–3 |
| `leaves` | varchar(20) | N，預設 NULL |  | 葉量比例；現行範圍 0–100 |
| `leaf_damage` | varchar(20) | N，預設 NULL |  | 葉片受損紀錄；1 表示有紀錄 |
| `comments` | varchar(255) | N，預設 NULL |  | 尚未轉換的原始備註文字；成功轉入 comments_json 後清空 |
| `comments_json` | json | N，預設 NULL |  | 標準備註與補充文字 JSON；匯入後拆入 census_record_comments |
| `stem_corrections_json` | json | N，預設 NULL |  | 背景更正 JSON；匯入後寫入 stem_corrections |
| `date` | date | N，預設 NULL | 索引 | 調查日期 |
| `people` | varchar(255) | N，預設 NULL |  | 來源調查人員文字；整理後對應 teams 與 team_members |
| `team_id` | bigint | N，預設 NULL |  | 調查團隊 id |
| `created_at` | timestamp | N，預設 `CURRENT_TIMESTAMP` |  | 建立時間 |

## 停用、備份及未使用資料表

- `record_2025`：欄位、型態與索引組合同 `record2`，但無 FK。正式匯入以 `CREATE TABLE ... LIKE record2` 建立，再備份第二次輸入；同年度重跑會取代該備份內容，見[資料處理](data-processing.md)。
- `import_stage_2017`～`import_stage_2024`：各年度的原始調查資料，各表欄位、型態、預設與索引均同 `import_stage`，無 FK。程式只操作無年份的 `import_stage`，不讀寫年度表。
- `tree_individuals_base`：現有程式未引用。相較現行 `tree_individuals` 多出 `spcode` varchar(50)、`qx`／`qy`／`subqx`／`subqy` int、`qudx`／`qudy` decimal(6,2)（皆 NN），以及 spcode、qx＋qy、subqx＋subqy 索引；spcode 的名錄版本與 qudx／qudy 的單位、原點待確認。2026-12-17 查核目前 migration 與可查得的 Git 歷史，未找到建立、改名或複製為 `tree_individuals_base` 的程式。Git commit `733dafd` 中最初的 `2026_04_09_000001_create_tree_individuals_table.php` 所定義的欄位、型態、空值、預設與索引組合，與本機此表相符；commit `9ba3230` 同時簡化建表 migration，並新增 `2026_06_11_000001_simplify_mortality_tree_individuals_table.php` 刪除現行表的七個背景欄位，未建立備份表。因此推測此表可能保留簡化前結構，但建立時間、方式與備份用途仍待確認。

## 查核事項與待確認

- 現行輸入代碼與限制見[資料說明](data-spec.md#五status-與-mode)及[資料輸入驗證](data-entry-validation.md)；空白、NULL、0、-1 不可一律互換。
- `data_batch_3` 與 `import_stage` 以文字保存來源原值，型態與工作表、正式表不同屬設計。
- 待確認（確認後再決定是否修正）：
  - 歷史正式 `status` 有現行代碼外的 `NA`、`3`、`-`。
  - 歷史正式值超出現行範圍：`branches` 385、`illumination` 12／21／30／34／44、`wounded_stem` 15、`liana` 1／2，`leaning` 亦有 10–150 以外的值；依原始調查紀錄確認，不自行正規化。
  - 歷史 `living_length` 的 -1 是否表示缺量。
  - 量測單位與定義：`dbh`、`living_length`、背景座標 `x`／`y` 的單位，`leaning` 角度基準，`liana` 與健康欄位的完整代碼釋義。
  - 跨表欄位長度不一致：`data_batch_3`／`import_stage` 的 `stemid`、`map` 為 varchar(20)，`data_batch_3.csp` 為 varchar(20)，工作表與正式表為 varchar(50)；`import_stage` 的 `status`、`mode` 為 varchar(10)，短於工作表與正式表。
  - `import_stage.team_id` 為有號 bigint，`teams.id` 為 bigint unsigned。
  - `record1`／`record2` 沒有 census＋stemid 唯一鍵，是否需要補上。
  - `comment_options.code` 可為 NULL 的標準選項是否需補代碼。
  - `tree_individuals_base` 的用途及保存政策。
