# 福山小苗資料字典

> 文件維護日期：2026-12-17

本文件列出福山小苗各資料表的欄位、型態、鍵值、關聯、空值、預設值與用途。資料模型、代碼意義及工作流程見[資料說明](data-spec.md)。

依本機 `fs_seedling`（connection `mysql3`）實際結構整理，2026-12-17 以 `SHOW CREATE TABLE`、索引及外鍵唯讀查核；只記錄資料結構，不記錄筆數與值分布，正式環境須另行核對。「空值／預設」欄 NN 為 NOT NULL，N 為可為 NULL；未註明預設者無預設。標示「待確認」者為依據不足，或與規格、程式不符的項目，追蹤於 README 待辦，不作為資料修正依據。

## 資料表總覽

| 分類 | 資料表 | 引擎 | 單位／鍵 | 程式使用 |
| --- | --- | --- | --- | --- |
| 正式 | `seedling_individuals` | InnoDB | 個體；`mtag` 唯一 | `FsSeedlingIndividual` |
| 正式 | `seedling_stems` | InnoDB | 枝幹；`tag` 唯一 | `FsSeedlingStem` |
| 正式 | `seedling_records` | InnoDB | 調查紀錄；`census`＋`tag` 唯一 | `FsSeedlingRecord` |
| 正式 | `seedling_cov` | InnoDB | 期次＋Trap＋Plot 環境紀錄 | `FsSeedlingCov` |
| 正式 | `seedling_roll` | InnoDB | 每期撿到環紀錄，同期可重複 tag | 匯入服務以 Query Builder 讀寫，無 Model |
| 中介 | `seedling` | InnoDB | 調查紀錄展開表，匯入大表時重建 | `FsSeedlingData` |
| 工作 | `record1`／`record2` | InnoDB | 本期小苗第一／二次輸入 | `FsSeedlingSlrecord1／2` |
| 工作 | `slcov1`／`slcov2` | InnoDB | 本期環境第一／二次輸入 | `FsSeedlingSlcov1／2` |
| 工作 | `slroll1`／`slroll2` | InnoDB | 本期撿到環第一／二次輸入 | `FsSeedlingSlroll1／2` |
| 備份 | `record_YYYYMM`、`slrecord_YYYYMM`、`slcov_YYYYMM`、`slroll_YYYYMM`、`seedling_YYYYMM` | 沿用來源 | 見[匯入後備份](data-processing.md#匯入後備份與清空工作表) | 匯入及輪替流程 |
| 停用 | `slrecord` | MyISAM | 舊中介表，無主鍵 | Model 保留，不再讀寫 |
| 備份 | `base`、`base_YYYYMM` | MyISAM | 舊小苗基本資料（個體位置），已視為備份 | `FsSeedlingBase` 無引用 |
| 舊資料 | `uptag` | MyISAM | 舊改號對照（tag→newtag） | 程式未使用 |
| 備份 | `seedling_original` | MyISAM | census 1–30 歷史備份資料 | 程式未使用 |
| 備份 | `seedling_4231` | MyISAM | 編號 4231 小苗的整併資料備份，census 45–51 | 程式未使用 |
| 舊資料 | `spinfo` | MyISAM | 舊物種表，無主鍵 | 小苗程式未使用；物種改由中央植物名錄 |

字元集：`seedling_individuals`、`seedling_stems`、`seedling_records`、`seedling_roll` 為 utf8mb4，其餘為 utf8mb3。

## 關聯

```text
seedling_individuals.mtag 1 ─── n seedling_stems.mtag      FK fk_seedling_stems_individual（ON DELETE RESTRICT／ON UPDATE CASCADE）
seedling_stems.tag        1 ─── n seedling_records.tag     FK fk_seedling_records_stem（ON DELETE RESTRICT／ON UPDATE CASCADE）
seedling_individuals.merge_to ──→ seedling_individuals.id  改號目標，無 FK
seedling_stems.merge_to       ──→ seedling_stems.id        改號目標，無 FK
record1／2.source_id          ──→ seedling_records.id      初始名單來源，無 FK
seedling_cov／seedling_roll 的 census、trap、plot          以值對應，無 FK；seedling_roll.tag 不一定對應現有枝幹
```

正式三表皆以 `deleted_at` 軟刪除；改號規則見[資料修改](data-modification.md#基本資料與改編號)。

## `seedling_individuals`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int unsigned | NN，自動遞增 | PK | 個體列 id；`merge_to` 指向此值 |
| `mtag` | char(12) | NN | UNIQUE | 個體編號（主幹 tag） |
| `merge_to` | int unsigned | N | | 改號／合併目標個體 id；有值時本列已軟刪除 |
| `trap` | int | NN | 複合索引 trap＋plot | 種子網編號 |
| `plot` | int | NN | 同上 | 小區編號 |
| `x`、`y` | int | N | | 小區內位置；`-1` 為缺座標，有效值 0～100 |
| `csp` | char(50) | N | 索引 | 物種中文名 |
| `spcode` | varchar(50) | N | 索引 | 物種代碼，匯入新個體時依 `csp` 由中央植物名錄帶入，查無為 `UNKUNK` |
| `updated_id` | char(20) | N | | 最後更新者帳號 |
| `created_at`、`updated_at` | datetime | N | | 建立／更新時間 |
| `deleted_at` | timestamp | N | | 軟刪除時間 |

## `seedling_stems`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int unsigned | NN，自動遞增 | PK | 枝幹列 id；`merge_to` 指向此值 |
| `mtag` | char(12) | NN | 索引、FK | 所屬個體 |
| `tag` | char(12) | NN | UNIQUE | 枝幹編號，格式 `mtag` 或 `mtag.枝號` |
| `branch` | int | N | | 分支號，由 tag 的 `.` 後段拆出，主幹為 0 |
| `ind` | int | N | 索引 | 該編號的小苗數量 |
| `sprout` | char(5) | N | 索引 | `FALSE` 種子苗或主幹；`TRUE` 萌蘗枝幹 |
| `merge_to` | int unsigned | N | | 改號目標枝幹 id |
| `updated_id` | char(20) | N | | 最後更新者 |
| `created_at`、`updated_at` | datetime | N | | 建立／更新時間 |
| `deleted_at` | timestamp | N | | 軟刪除時間 |

## `seedling_records`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int unsigned | NN，自動遞增 | PK | 調查紀錄 id；工作表 `source_id` 指向此值 |
| `census` | int | NN | UNIQUE census＋tag、索引 | 調查期次 |
| `year`、`month` | int | NN | | 調查年月 |
| `date` | date | N | 索引 | 調查日期 |
| `tag` | char(12) | NN | 索引、FK | 枝幹編號 |
| `ht` | float | N | | 苗高（cm）；特殊值見[量測特殊值](data-spec.md#量測特殊值) |
| `cotno` | int | N | | 子葉數 |
| `leafno` | int | N | | 真葉數；`99` 為超過 50 |
| `recruit` | char(2) | N | | 招募類型 R／O／T／S／N |
| `status` | char(2) | N | 索引 | 狀態 A／G／D／N |
| `note` | varchar(255) | N | | 調查備註；多數為 NULL |
| `updated_id` | char(20) | N | | 最後更新者 |
| `created_at`、`updated_at` | datetime | N | | 建立／更新時間 |
| `deleted_at` | timestamp | N | | 軟刪除時間 |

## `seedling_cov`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `census` | int unsigned | NN | | 調查期次，與 records 相同 |
| `year`、`month` | int | NN | | 調查年月 |
| `date` | char(10) | NN | | 調查日期字串 `YYYY-MM-DD` |
| `trap`、`plot` | int | NN | 索引 trap | 種子網及小區 |
| `cov` | float | NN | | 地表覆蓋度 0～100；歷史資料有 `-1` |
| `ht` | float | NN | | 覆蓋高度；歷史調查資料，現已不調查，保留欄位與既有資料，新匯入固定寫 0 |
| `canopy` | char(2) | NN | | 冠層 U 多層／I 一層／G 無；歷史資料有 `NA` |
| `note` | varchar(255) | NN | | 備註；匯入時 NULL 轉空字串 |

無更新者欄位，亦無 census＋trap＋plot 唯一鍵，由匯入檢查阻擋新重複；census 30 原有的重複及誤植已於 2026-12-16 修復，見[資料修復紀錄](data-corrections.md#2026-12-16census-30-覆蓋度樣區誤植與重複)。

## `seedling_roll`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `census` | int unsigned | NN | 索引 | 調查期次 |
| `year`、`month` | int | NN | | 調查年月，依 census 的正確年月 |
| `date` | char(10) | NN | | 撿到日期 `YYYY-MM-DD` |
| `trap`、`plot` | int | NN | 複合索引 | 撿到的種子網及小區 |
| `tag` | char(12) | NN | 索引 | 撿到的環號；同期可重複，可能不在 `seedling_stems` |
| `note` | varchar(255) | N | | 備註；空字串存為 NULL |
| `updated_id` | char(20) | N | | 新匯入為執行匯入的管理員；歷史資料為原工作表的輸入者 |
| `created_at` | datetime | N | | 匯入時間；歷史合併資料為 NULL |
| `updated_at` | datetime | N | | 歷史資料為原工作表更新時間（僅有日期者補 00:00:00）；新匯入為 NULL |

## `seedling`（整併表）

由未刪除的正式三表重建，不含 x／y 與軟刪除欄位；`id` 為重建流水號，不可當作識別。整併表其餘欄位依同名欄對應。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 重建流水號，不可當作識別 |
| `census` | int | NN | 索引 | 調查期次 |
| `year` | int | NN | 索引 | 調查年 |
| `month` | int | NN | | 調查月 |
| `date` | char(10) | NN | | 調查日期字串 |
| `trap` | int | NN | 索引 | 種子網編號 |
| `plot` | int | NN | | 小區編號 |
| `tag` | char(12) | NN | 索引 | 枝幹編號 |
| `mtag` | char(12) | NN | | 個體編號 |
| `csp` | char(50) | NN | 索引 | 物種中文名 |
| `sp` | varchar(50) | NN，預設空字串 | | 物種代碼，重建時取 `seedling_individuals.spcode`；由 migration `2026_12_17_000003_add_sp_to_fs_seedling_analysis_table` 新增並回填。未知或暫定種（unknown、`?` 開頭等）為 `UNKUNK`。資料檢視不顯示，下載輸出 |
| `ht` | float | NN | | 苗高 |
| `cotno`、`leafno` | int | NN | | 子葉數、真葉數 |
| `ind` | int | NN | | 該編號的小苗數量 |
| `note` | varchar(255) | NN | | 調查備註 |
| `recruit` | char(2) | NN | 複合索引 recruit＋status＋sprout | 招募類型 |
| `status` | char(2) | NN | 同上 | 狀態 |
| `sprout` | char(5) | NN | 同上 | `TRUE`／`FALSE` |

## `record1`／`record2`

兩表結構相同，僅 `record1` 另有 `alternote_completed`、`deleted_at`。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 工作列 id（work_id） |
| `census`、`year`、`month` | int | NN | | 本期期次與年月 |
| `date` | char(10) | NN | | 調查日期 |
| `trap` | int | NN | 索引 | 種子網編號 |
| `plot` | int | NN | | 小區編號 |
| `tag`、`mtag` | char(12) | NN | | 枝幹／個體編號 |
| `csp` | char(20) | NN | | 物種中文名（較正式表 char(50) 短） |
| `ht` | float | N | | 苗高 |
| `cotno`、`leafno` | int | N | | 子葉數、真葉數 |
| `ind` | int | NN，預設 1 | | 該編號的小苗數量，同 stems.ind |
| `note` | varchar(255) | NN | | 調查備註 |
| `recruit`、`status` | char(2) | NN | | 招募類型、狀態 |
| `sprout` | char(5) | NN | | `TRUE`／`FALSE` |
| `x`、`y` | int | NN | | 位置 |
| `updated_at` | varchar(255) | N | | 最後更新時間字串 |
| `alternote` | varchar(255) | NN | | 特殊修改說明 |
| `updated_id` | char(20) | NN | | 最後輸入者 |
| `alternote_completed` | tinyint(1) | NN，預設 0 | | 僅 record1；特殊修改完成勾選 |
| `deleted_at` | timestamp | N | | 僅 record1；工作列軟刪除 |
| `source_id` | int unsigned | N | 索引 | 來源 `seedling_records.id`，新增苗為 NULL，見[雙次輸入工作表](data-spec.md#三雙次輸入工作表) |

## `slcov1`／`slcov2`

兩表結構相同。無 census 欄，匯入時帶入本次 census；無 `ht` 欄。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `year`、`month` | int | N | | 本期年月 |
| `date` | char(10) | N | | 調查日期字串 |
| `trap` | int | N | 索引 | 種子網編號 |
| `plot` | int | N | | 小區編號 |
| `cov` | float | N | | 地表覆蓋度 |
| `canopy` | char(2) | N | | 冠層 |
| `note` | varchar(255) | N | | 備註 |
| `updated_at` | varchar(255) | N | | 最後更新時間字串 |
| `updated_id` | char(20) | N | | 最後輸入者 |

## `slroll1`／`slroll2`

兩表結構相同。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `year`、`month` | int | NN | | 本期年月 |
| `date` | char(10) | NN | | 撿到日期 |
| `trap` | int | NN | 索引 | 種子網編號 |
| `plot` | int | NN | | 小區編號 |
| `tag` | char(12) | NN | | 撿到的環號 |
| `note` | varchar(255) | N | | 備註 |
| `updated_at` | varchar(255) | NN | | 最後更新時間字串 |
| `updated_id` | char(20) | NN | | 最後輸入者 |

## 停用、備份及未使用資料表

- `slcov_YYYYMM`、`slroll_YYYYMM`、`slrecord_YYYYMM`、`seedling_YYYYMM`：欄位同來源工作表或整併表；本機現有為 MyISAM。2026-12-16 以前的 `slroll_YYYYMM` 已合併至 `seedling_roll` 並刪除，之後每次匯入重新建立。`slrecord_YYYYMM` 為改名前的 record 備份，無 `source_id`、`alternote_completed`、`deleted_at`。
- `slrecord`：欄位同整併表另加 `x`、`y`（N）、`updated_at`；`id` 非自動遞增、無主鍵。
- `base`、`base_YYYYMM`：舊小苗基本資料，現已由 `seedling_individuals` 取代，視為備份。欄位 `id`、`trap`、`plot`、`mtag` char(10)、`x`、`y`、`updated_id`、`updated_at` char(200)，索引 mtag。
- `uptag`：`id` PK、`tag`、`mtag`、`newtag`、`newmtag`，皆 char(10)。
- `seedling_original`：census 1–30 的歷史備份資料。欄位 census、year、month、date、trap、plot、tag、`tag2`（可能為後來給的 mtag）、csp、`stype`（小苗類型）、ht、cotno、leafno、`status` char(10)、ind、note；`status` 為舊代碼，與現行 A／G／D／N 不同。
- `seedling_4231`：編號 4231 小苗（15 個 tag）的備份，欄位同整併表。
- `spinfo`：舊物種屬性表（CSP、SP、科屬、APG 分類、`seedling_ht`、`seed_mass` 等），無主鍵。

