# 南仁山樹木健康資料字典

> 文件維護日期：2026-12-23

資料庫 `njs_mortality`（連線 `njs_mortality`）。資料分層與欄位意義見[資料說明](data-spec.md)，代碼與清理規則見[調查欄位說明](field-definitions.md)。資料表由 migration `2026_12_23_000001_create_njs_mortality_tables` 建立；Model 位於 `app/Models/NjsMortality/`。

## 資料表總覽

| 分層 | 資料表 | Model | 用途 |
| --- | --- | --- | --- |
| 原始 | `raw_lan_2022`～`raw_lan_2026`、`raw_nani_2022`～`raw_nani_2026` | 無（以查詢建構器讀寫） | 每個原始 CSV 一張，逐列保存原值 |
| 中介 | `cleaned_rows` | `CleanedRow` | 由 raw 重建的清理後資料，只用於歷史匯入 |
| 中介 | `cleaning_changes` | `CleaningChange` | 重建 cleaned 時每筆修改的追溯紀錄 |
| 正式 | `plots` | `Plot` | 樣區 |
| 正式 | `trees` | `Tree` | 植株（TAG） |
| 正式 | `stems` | `Stem` | 分枝（TAG-b） |
| 正式 | `stem_records` | `StemRecord` | 分枝年度記錄 |
| 修改 | `review_items` | `ReviewItem` | 資料修改的待處理問題 |
| 修改 | `record_changes` | `RecordChange` | 正式年度記錄的修改紀錄 |

## 關聯

```text
plots.id   1 ─── n trees.plot_id         FK
trees.id   1 ─── n stems.tree_id         FK
stems.id   1 ─── n stem_records.stem_id  FK
stem_records.id 1 ─── n review_items.stem_record_id    FK（ON DELETE CASCADE）
stem_records.id 1 ─── n record_changes.stem_record_id  FK
cleaned_rows.id 1 ─── n cleaning_changes.cleaned_row_id  FK（ON DELETE CASCADE；刪除列為 NULL）
raw_*（raw_table＋raw_id）──→ cleaned_rows、cleaning_changes  無 FK
trees.spcode ──→ plant_catalog.site_species（site = nanjenshan）  跨資料庫，無 FK
```

## raw 資料表

共同欄位：`id`（PK）、`source_row`（int unsigned，UNIQUE，來源列號，不含表頭）、timestamps。其餘欄位為 varchar(100) 或 text（`note`、`previous_note`），全部 nullable，原值照存。`tag`＋`b` 有複合索引。

| 原始表頭 | 欄位 | 出現年度 |
| --- | --- | --- |
| X1、Y1、X2、Y2 | `x1`、`y1`、`x2`、`y2` | 全部 |
| TAG、b、Name | `tag`、`b`、`name` | 全部 |
| POM19 | `pom19` | 全部 |
| D19 | `d19` | 2022–2024 |
| DBH | `dbh` | 2025–2026 |
| Year | `year` | 全部 |
| 整株狀態、整株存活狀態 | `whole_status` | 全部 |
| Tag-B狀態、Tag.B狀態、分枝存活狀態 | `branch_status` | 全部 |
| 存活長度 | `living_length` | 全部 |
| 樹冠光照度、葉冠光照度 | `light` | 全部 |
| 葉冠完整度、枝冠完整度 | `leaf_crown`、`branch_crown` | 全部 |
| 真菌感染度、真菌有無 | `fungi` | 全部（2022–2025 為感染度） |
| 纏繞植物、纏繞植物種類、纏繞植物類別 | `climber` | 全部 |
| 纏繞覆蓋度、纏繞植物覆蓋度 | `climber_cover` | 全部 |
| Tag-B死狀 | `branch_dead_form` | 2022–2025 |
| 主軸形態、主軸型態 | `stem_form` | 全部 |
| 主軸斷點離離、主軸斷點距離、主軸斷點離樹基距離 | `break_height` | 全部 |
| 主軸偏斜 | `leaning` | 全部 |
| 主軸異常度、主軸異常增生度、主軸異常增生 | `abnormal_growth` | 全部 |
| 樹冠被藤蓋比、樹冠被藤覆蓋度、樹冠被藤覆蓋程度 | `crown_vine` | 全部 |
| 昆蟲、昆蟲有無 | `insect` | 2025–2026 |
| Note2022～Note2025、Note | `note` | 全部 |
| Note 2025（Lan 2026）、Note2025（NanI 2026） | `previous_note` | 2026 |
| 調查者、紀錄者 | `surveyor`、`recorder` | 2022–2025、Lan 2026 |
| 拍照者、調查日期 | `photographer`、`survey_date` | Lan 2026 |

NanI 2026 的「Note2025」是預印的前次備註，存入 `previous_note`，不是當年度備註。

## `cleaned_rows`

| 欄位 | 型態 | 空值 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN | PK | |
| `raw_table`、`raw_id` | varchar(30)、bigint unsigned | N | 複合索引 | 來源 raw 表與列；個案補建列為 NULL |
| `plot_code` | varchar(10) | NN | UNIQUE（plot_code＋survey_year＋tag＋branch_no） | `Lan`、`NanI` |
| `survey_year` | smallint unsigned | NN | 同上 | |
| `tag` | varchar(20) | NN | 同上 | |
| `branch_no` | smallint unsigned | NN | 同上 | b |
| `x1`、`y1` | smallint unsigned | N | | 座標 |
| `x2`、`y2` | tinyint unsigned | N | | 座標 |
| `species_name` | varchar(50) | N | | 清理後中文名 |
| `pom19` | smallint unsigned | N | | |
| `dbh` | decimal(6,1) | N | | |
| 觀察欄位 | 同 `stem_records` | | | 見下方 |

## `cleaning_changes`

| 欄位 | 型態 | 空值 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN | PK | |
| `cleaned_row_id` | bigint unsigned | N | FK（cascade） | 刪除列為 NULL |
| `raw_table`、`raw_id` | varchar(30)、bigint unsigned | N | | 來源 raw 列 |
| `plot_code`、`survey_year`、`tag`、`branch_no` | 同 cleaned | NN | 複合索引 | 刪除列也能辨識 |
| `field` | varchar(50) | NN | | 修改欄位；整列刪除或補建記為 `row` |
| `old_value`、`new_value` | text | N | | |
| `change_type` | varchar(10) | NN | 複合索引（change_type＋code） | `rule`、`case` |
| `code` | varchar(50) | NN | 同上 | 規則或個案代碼 |
| `reason` | text | N | | |

## `plots`

`id`（PK）、`code` varchar(10) UNIQUE、`name` varchar(50)、`sort_order` tinyint unsigned、timestamps。Migration 寫入 `Lan`／欖仁溪、`NanI`／南仁山樣區 I。

## `trees`

| 欄位 | 型態 | 空值 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN | PK | |
| `plot_id` | bigint unsigned | NN | FK、UNIQUE（plot_id＋tag） | |
| `tag` | varchar(20) | NN | 同上 | |
| `x1`、`y1` | smallint unsigned | N | | |
| `x2`、`y2` | tinyint unsigned | N | | |
| `spcode` | varchar(50) | N | 索引 | 南仁山名錄代碼；對不到為 NULL |
| `species_name` | varchar(50) | N | | |
| `note` | text | N | | |

## `stems`

| 欄位 | 型態 | 空值 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN | PK | |
| `tree_id` | bigint unsigned | NN | FK、UNIQUE（tree_id＋branch_no） | |
| `branch_no` | smallint unsigned | NN | 同上 | b |
| `pom19` | smallint unsigned | N | | |
| `dbh` | decimal(6,1) | N | | |
| `note` | text | N | | |

## `stem_records`

`id`（PK）、`stem_id`（FK）、`survey_year`（smallint unsigned；UNIQUE stem_id＋survey_year，另有索引）、下列觀察欄位、`created_by`／`updated_by`（bigint unsigned，N，中央使用者 id，無 FK）、timestamps。

| 觀察欄位 | 型態 | 說明 |
| --- | --- | --- |
| `whole_status`、`branch_status` | varchar(4) | `A`、`D1`…、`M1`… |
| `living_length` | decimal(5,2) | m；顯示時不補 0 |
| `stem_form` | varchar(5) | S、B、U、P、U/B、P/B |
| `break_height` | decimal(5,2) | m；顯示時不補 0；S、P、U 為 NULL（顯示 N） |
| `leaning` | smallint unsigned | ° |
| `abnormal_growth`、`branch_crown`、`leaf_crown`、`direct_light`、`climber_cover`、`crown_vine_cover` | tinyint unsigned | % |
| `climber_type` | varchar(10) | L、V、S、N 及組合 |
| `fungi`、`insect` | tinyint unsigned | 0、1 |
| `note` | text | 當年度備註 |
| `survey_date` | date | |
| `surveyor`、`recorder`、`photographer` | varchar(100) | |

觀察欄位全部 nullable；NULL 表示未調查或不適用，不等於 0。

## `review_items`

`id`（PK）、`stem_record_id`（FK）、`issue`（varchar(40)，問題代碼；UNIQUE stem_record_id＋issue）、`fields`（varchar(255)，相關欄位，逗號分隔）、`detail`（text，N，例：原記值）、`completed_at`（timestamp，N；有值表示已處理）、`completed_by`（bigint unsigned，N，中央使用者 id，無 FK）、timestamps。整株層級的問題記在該年度主幹。檢核項目見[資料處理](data-processing.md#檢核項目)。

## `record_changes`

每格修改一列：`id`（PK）、`stem_record_id`（FK）、`field`（varchar(50)）、`old_value`／`new_value`（text，N）、`source`（varchar(20)：`historical` 前期資料、`tag` 個別編號）、`is_auto`（boolean，存活狀態自動計算的連動修改）、`changed_by`（bigint unsigned，N，中央使用者 id，無 FK）、timestamps。

## 查核事項與待確認

- 主軸斷點記兩個值者（例：Lan 7113-0 2024 年 2.5/4）：`break_height` 留 NULL，原值移入 `note`，見[調查欄位說明](field-definitions.md#系統可判定的修正規則)。
