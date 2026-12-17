# 福山小苗實驗資料字典

> 文件維護日期：2026-12-17

本文件列出福山小苗實驗各資料表的欄位、型態、鍵值、關聯、空值、預設值與用途。正式資料模型、狀態與量測識別值見[資料說明](data-spec.md)，raw／cleaned 整理規則見[歷史資料匯入整理](historical-data-import.md)。

依本機 `fs_seedling_exp`（connection `fs_seedling_exp`）實際結構整理，2026-12-17 以 `SHOW CREATE TABLE`、索引及外鍵唯讀查核，並比對現有程式與文件；只記錄資料結構，不記錄筆數與值分布，正式環境須另行核對。「空值／預設」欄 NN 為 NOT NULL，N 為可為 NULL；未註明預設者無預設。標示「待確認」者為依據不足，或與規格、程式不符的項目，追蹤於 README 待辦，不作為資料修正依據。

## 資料表總覽

| 分類 | 資料表 | 引擎 | 單位／鍵 | 程式使用 |
| --- | --- | --- | --- | --- |
| 設定 | `experiments` | InnoDB | 實驗；code 唯一 | 各 Service 以 Query Builder 讀寫，無 Model |
| 設定 | `plots` | InnoDB | 樣區／Treatment；experiment_id＋plot_code 唯一 | 同上 |
| 正式 | `individuals` | InnoDB | 個體；plot_id＋individual_no 唯一 | 同上 |
| 正式 | `records` | InnoDB | 每月調查紀錄；individual_id＋survey_date、individual_id＋survey_period 各唯一 | 同上；日常輸入直接寫入 |
| 工作 | `surveys` | InnoDB | 每月調查批次；experiment_id＋survey_period 唯一 | `SeedlingExperimentSurveyService`、`SeedlingExperimentEntrySaveService` |
| 工作 | `survey_individuals` | InnoDB | 批次固定名單；survey_id＋individual_id、survey_id＋survey_order 各唯一 | 同上及 `SeedlingExperimentRecordPaperExporter` |
| 原始 | `groundcover_phase1_raw` | InnoDB | 第一期上傳原值，逐列保存 | `SeedlingExperimentSpreadsheetImporter`、`Phase1RawStatusNormalizer` |
| 中介 | `groundcover_phase1_cleaned` | InnoDB | 由第一期 raw 重建的整理資料 | `SeedlingExperimentSpreadsheetImporter`、`Phase1FormalDataImporter` |
| 原始 | `groundcover_phase2_raw` | InnoDB | 第二期上傳原值（含調查順序），逐列保存 | `SeedlingExperimentSpreadsheetImporter`、`Phase2RawStatusNormalizer` |
| 中介 | `groundcover_phase2_cleaned` | InnoDB | 由第二期 raw 重建的整理資料 | `SeedlingExperimentSpreadsheetImporter`、`Phase2FormalDataImporter` |
| 原始 | `greenhouse_raw` | InnoDB | 溫室上傳原值，逐列保存 | `SeedlingExperimentSpreadsheetImporter` |
| 中介 | `greenhouse_cleaned` | InnoDB | 由溫室 raw 重建的整理資料 | `SeedlingExperimentSpreadsheetImporter`、`GreenhouseFormalDataImporter` |
| 來源 | `greenhouse_survey_orders` | InnoDB | 溫室調查順序參考檔；survey_order、plot＋no 各唯一 | `SeedlingExperimentSpreadsheetImporter` |
| 備份 | `groundcover_phase2_raw_backup_20261030_before_reupload` | InnoDB | 第二期 raw 重新上傳前備份 | 程式未使用 |

字元集：全部為 utf8mb4。

## 關聯

```text
experiments.id 1 ─── n plots.experiment_id                       FK seedling_experiment_plots_experiment_id_foreign（ON DELETE NO ACTION／ON UPDATE NO ACTION）
plots.id       1 ─── n individuals.plot_id                       FK seedling_experiment_individuals_plot_id_foreign（ON DELETE NO ACTION／ON UPDATE NO ACTION）
individuals.id 1 ─── n records.individual_id                     FK seedling_experiment_records_individual_id_foreign（ON DELETE NO ACTION／ON UPDATE NO ACTION）
experiments.id 1 ─── n surveys.experiment_id                     FK seedling_experiment_surveys_experiment_id_foreign（ON DELETE NO ACTION／ON UPDATE NO ACTION）
surveys.id     1 ─── n survey_individuals.survey_id              FK seed_survey_item_survey_fk（ON DELETE CASCADE／ON UPDATE NO ACTION）
individuals.id 1 ─── n survey_individuals.individual_id          FK seed_survey_item_individual_fk（ON DELETE NO ACTION／ON UPDATE NO ACTION）
records.id     1 ─── n survey_individuals.previous_record_id     FK seed_survey_item_previous_fk（ON DELETE SET NULL／ON UPDATE NO ACTION）
records.id     1 ─── n survey_individuals.record_id              FK seed_survey_item_record_fk（ON DELETE SET NULL／ON UPDATE NO ACTION）
groundcover_phase1_raw.id 1 ─── n groundcover_phase1_cleaned.raw_id  FK seedling_groundcover_phase1_cleaned_raw_id_foreign（ON DELETE NO ACTION／ON UPDATE NO ACTION）
groundcover_phase2_raw.id 1 ─── n groundcover_phase2_cleaned.raw_id  FK seedling_groundcover_phase2_cleaned_raw_id_foreign（ON DELETE NO ACTION／ON UPDATE NO ACTION）
greenhouse_raw.id         1 ─── n greenhouse_cleaned.raw_id          FK greenhouse_cleaned_raw_id_foreign（ON DELETE CASCADE／ON UPDATE NO ACTION）
*_cleaned ──→ plots／individuals／records       歷史匯入依 survey_date 寫入正式表，正式表不保存 cleaned id 或來源列號，無 FK
greenhouse_survey_orders.plot＋no ──→ greenhouse_raw.plot＋no   以 Treatment＋No. 套用調查順序，無 FK
surveys.prepared_by／started_by／completed_by ──→ 中央帳號 id   跨庫，無 FK
```

各表均無 `deleted_at`，未使用軟刪除。

## `experiments`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `code` | varchar(255) | NN | UNIQUE | 實驗代碼：`groundcover_phase1`、`groundcover_phase2`、`greenhouse`；程式以此限定資料範圍 |
| `name` | varchar(255) | NN | | 實驗名稱 |
| `description` | text | N | | 說明 |
| `start_date` | date | N | | 實驗開始日期 |
| `end_date` | date | N | | 實驗結束日期；進行中為 NULL |
| `is_active` | tinyint(1) | NN，預設 1 | 索引 | 1 為進行中，0 為已結束（第一期） |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## `plots`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `experiment_id` | bigint unsigned | NN | UNIQUE（experiment_id＋plot_code）、FK | 所屬實驗 |
| `plot_code` | varchar(255) | NN | UNIQUE（experiment_id＋plot_code） | 地被實驗為完整 Plot；溫室實驗為 Treatment，最後一碼為遮蔭處理 |
| `density` | int unsigned | N | | 密度；第一期固定 1，第二期 1–3 且同一 Plot 各期一致，溫室為 NULL |
| `note` | text | N | | 備註 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## `individuals`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `plot_id` | bigint unsigned | NN | UNIQUE（plot_id＋individual_no）、FK | 所屬樣區／Treatment |
| `individual_no` | varchar(255) | NN | UNIQUE（plot_id＋individual_no） | 個體編號（No.）；補植使用新編號建立新個體 |
| `survey_order` | int unsigned | N | 索引 | 調查順序；第一期為 NULL，第二期與溫室必填且各期一致 |
| `species_id` | bigint unsigned | N | 索引 | 預留物種名錄 id；目前不連接名錄，全部為 NULL |
| `species_name` | varchar(255) | N | 索引 | 物種中文名，只有香楠、黃杞（溫室只有香楠） |
| `start_date` | date | N | | 第一次正式出現在調查紀錄的日期 |
| `end_date` | date | N | | 停止追蹤日期（第一次有效 G）；NULL 表示仍追蹤 |
| `death_date` | date | N | 索引 | 第一次判斷死亡（D 或直接 G）的日期；恢復追蹤時清除 |
| `note` | text | N | | 備註 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## `records`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `individual_id` | bigint unsigned | NN | UNIQUE（individual_id＋survey_date）、UNIQUE（individual_id＋survey_period）、FK | 所屬個體 |
| `survey_date` | date | NN | 索引 | 實際調查日期 |
| `survey_period` | char(7) | NN | 索引 | 調查期 `YYYY-MM`，由 survey_date 年月產生 |
| `status` | varchar(255) | NN | 索引 | A 存活、D 判斷死亡但仍見個體、G 個體消失，定義見[調查與狀態](data-spec.md#四調查與狀態) |
| `length` | decimal(10,2) | N | | 長度（溫室來源稱高度），單位為公分（cm）；-1 為補登 A，-4 為 D／G |
| `cotyledon_count` | int | N | | 子葉數；只有第二期使用，第一期與溫室為 NULL；-1、-4 同 length |
| `leaf_count` | int | N | | 葉片數；-1、-4 同 length |
| `note` | text | N | | 調查備註 |
| `is_backfilled` | tinyint(1) | NN，預設 0 | | 1 為補登 A（量測欄位全為 -1），見[恢復追蹤與補登](data-spec.md#五恢復追蹤與補登) |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

已完成輸入的適用量測欄位不可為 NULL；NULL 只用於不適用的欄位（第一期與溫室的子葉數）。正式紀錄不保存來源檔名、工作表或列號。

## `surveys`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `experiment_id` | bigint unsigned | NN | UNIQUE（experiment_id＋survey_period）、FK | 所屬實驗；第一期不建立批次 |
| `survey_period` | char(7) | NN | UNIQUE（experiment_id＋survey_period） | 調查期 `YYYY-MM` |
| `default_survey_date` | date | N | | 開始輸入時設定的預設調查日期 |
| `status` | varchar(255) | NN，預設 `prepared` | 索引 | `prepared` 已建名單、`in_progress` 輸入中、`completed` 已完成本期 |
| `prepared_by`、`started_by`、`completed_by` | bigint unsigned | N | | 準備／開始／完成者的中央帳號 id（`auth()->id()`），非帳號字串 |
| `prepared_at`、`started_at`、`completed_at` | timestamp | N | | 準備／開始／完成時間 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## `survey_individuals`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `survey_id` | bigint unsigned | NN | UNIQUE（survey_id＋individual_id）、UNIQUE（survey_id＋survey_order）、FK | 所屬調查批次；批次刪除時一併刪除 |
| `individual_id` | bigint unsigned | NN | 索引、FK | 本期固定名單中的個體 |
| `previous_record_id` | bigint unsigned | N | 索引、FK | 建立名單時該個體最新一筆正式紀錄，供預帶前期值；紀錄刪除時設為 NULL |
| `survey_order` | int unsigned | NN | UNIQUE（survey_id＋survey_order） | 本期調查順序，取自 individuals.survey_order |
| `record_id` | bigint unsigned | N | 索引、FK | 本期已寫入的正式紀錄；NULL 表示尚未輸入，完成本期前須全部有值 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## `groundcover_phase1_raw`／`groundcover_phase2_raw`／`greenhouse_raw`

三表逐列保存上傳原值，型態皆為文字，不因後續判定改寫。欄位依實驗不同：第一期無 `survey_order`、`density`、`cotyledon_count`；第二期多 `survey_order`（int unsigned）、`density`、`cotyledon_count`；溫室多 `survey_order`、`shade`，無 `density`、`cotyledon_count`。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼；cleaned.raw_id 指向此值 |
| `survey_order` | int unsigned（第二期）、varchar(255)（溫室） | N | 索引（第二期） | 來源調查順序；第一期無此欄 |
| `shade` | varchar(255) | N | | 僅溫室；遮蔭處理，應等於 Treatment 最後一碼 |
| `date` | varchar(255) | N | | 來源日期文字 |
| `plot` | varchar(255) | N | 索引 | 來源 Plot／Treatment |
| `density` | varchar(255) | N | | 僅第二期；來源密度文字 |
| `no` | varchar(255) | N | | 來源個體編號 |
| `species` | varchar(255) | N | | 來源物種 |
| `length` | varchar(255) | N | | 來源長度（溫室為高度）文字，單位為公分 |
| `cotyledon_count` | varchar(255) | N | | 僅第二期；來源子葉數文字 |
| `leaf_count` | varchar(255) | N | | 來源葉片數文字 |
| `status` | varchar(255) | N | | 來源 Status 原值 |
| `note` | text | N | | 來源備註 |
| `source_file` | varchar(255) | NN | 複合索引 source_file＋source_sheet＋source_row | 上傳檔名 |
| `source_sheet` | varchar(255) | N | 同上 | 工作表名稱 |
| `source_row` | int unsigned | N | 同上 | 來源列號 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## `groundcover_phase1_cleaned`／`groundcover_phase2_cleaned`／`greenhouse_cleaned`

由全部 raw 重建，套用格式正規化、共用整理規則及人工修正，是歷史正式資料的建立來源；規則見[Raw 產生 cleaned 的共用整理](historical-data-import.md#二raw-產生-cleaned-的共用整理)。欄位差異同 raw。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `raw_id` | bigint unsigned | 地被兩期 N；溫室 NN | 索引、FK | 來源 raw 列；地被 NULL 表示人工補建 |
| `survey_order` | int unsigned | N | 索引 | 僅第二期與溫室；調查順序，人工補建列沿用同株其他紀錄 |
| `shade` | varchar(255) | N | 索引 | 僅溫室；遮蔭處理（L、S），為 Treatment 最後一碼 |
| `survey_date` | date | N | 索引 | 調查日期 |
| `plot` | varchar(255) | N | 索引；複合索引 plot＋individual_no | Plot／Treatment，已去除前後空白 |
| `density` | decimal(10,3) | N | | 僅第二期；密度，正式表轉為整數 |
| `individual_no` | varchar(255) | N | 複合索引 plot＋individual_no | 個體編號 |
| `species` | varchar(255) | N | | 物種 |
| `length` | decimal(10,2) | N | | 長度（cm）；-1 補登、-4 D／G |
| `cotyledon_count` | int | N | | 僅第二期；子葉數 |
| `leaf_count` | int | N | | 葉片數 |
| `status` | varchar(255) | N | 索引 | 整理後 A／D／G |
| `note` | text | N | | 來源備註 |
| `clean_note` | text | N | | 整理時記錄的修改說明 |
| `source_file`、`source_sheet`、`source_row` | varchar(255)、varchar(255)、int unsigned | source_file NN；其餘 N | 複合索引（地被兩期） | 沿用 raw 來源位置 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## `greenhouse_survey_orders`

一次性上傳的溫室調查順序參考檔，欄位同 `greenhouse_raw`，但 `survey_order` 為 int unsigned NN，`plot`、`no` 為 NN。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `survey_order` | int unsigned | NN | UNIQUE、索引 | 調查順序 |
| `shade` | varchar(255) | N | 索引 | 遮蔭處理 |
| `date`、`species`、`length`、`leaf_count`、`status` | varchar(255) | N | | 參考檔原值 |
| `plot` | varchar(255) | NN | UNIQUE（plot＋no）、索引 | Treatment |
| `no` | varchar(255) | NN | UNIQUE（plot＋no） | 個體編號 |
| `note` | text | N | | 參考檔備註 |
| `source_file` | varchar(255) | NN | | 上傳檔名 |
| `source_sheet` | varchar(255) | N | | 工作表名稱 |
| `source_row` | int unsigned | N | | 來源列號 |
| `created_at`、`updated_at` | timestamp | N | | 建立／更新時間 |

## 停用、備份及未使用資料表

- `groundcover_phase2_raw_backup_20261030_before_reupload`：2026-10-30 第二期 raw 改為含調查順序的來源檔重新上傳前的備份，來源檔為「地被實驗 2-原.csv」。結構同 `groundcover_phase2_raw`，但無 `survey_order` 欄與其索引。由 migration `2026_11_02_000006_shorten_fs_seedling_experiment_table_names` 自 `seedling_groundcover_phase2_raw_backup_20261030_before_reupload` 改名；建立備份的程式未留存。程式不讀寫。

## 查核事項與待確認

- `survey_period` 由 `survey_date` 年月產生；調查批次為 `in_progress` 時，`survey_individuals.record_id` 為 NULL 表示尚未輸入，不代表缺漏或死亡。
- cleaned 不一定與 raw 一一對應：第一期 raw 的 [PM006-R／M133 重複列](phase1-manual-corrections.md#pm006-rm133-重複列)未進入 cleaned；第二期 cleaned 有人工補建列，`raw_id` 為 NULL，見[地被實驗第二期](historical-data-import.md#五地被實驗第二期)。
