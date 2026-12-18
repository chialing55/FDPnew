# 南仁山小苗資料字典

> 文件維護日期：2026-12-17

本文件列出南仁山小苗資料表的欄位、型態、鍵值、關聯、空值、預設值與用途。現行查閱與輸出見[資料檢視](data-viewer.md)及[資料下載](data-download.md)。

依本機 `njs_seedling`（connection `njs_seedling`）實際結構整理，2026-12-17 以 `SHOW CREATE TABLE`、索引及外鍵唯讀查核，並比對現有程式與文件；只記錄資料結構，不記錄筆數與值分布，正式環境須另行核對。「空值／預設」欄 NN 為 NOT NULL，N 為可為 NULL；未註明預設者無預設。標示「待確認」者為依據不足，或與規格、程式不符的項目，列於「查核事項與待確認」，不作為資料修正依據。

## 資料表總覽

| 分類 | 資料表 | 引擎 | 單位／鍵 | 程式使用 |
| --- | --- | --- | --- | --- |
| 設定 | `censuses` | InnoDB | 年月期次；census／ym 為非唯一索引 | `NjsSeedling\Census`；檢視與下載以 Query Builder 連接 |
| 設定 | `quadrats` | InnoDB | quadrat 唯一 | `NjsSeedling\Quadrat`；樣方下載與檢視 |
| 正式 | `seedling_individuals` | InnoDB | tag 非唯一且無索引；id 主鍵 | `NjsSeedling\SeedlingIndividual`；檢視與下載 |
| 正式 | `seedling_records` | InnoDB | tag＋census 唯一 | `NjsSeedling\SeedlingRecord`；檢視與下載 |
| 設定 | `spinfo` | InnoDB | csp／spcode 各唯一 | `NjsSeedling\Spinfo`；物種連接及代碼回填 migration |
| 來源 | `fulldata` | InnoDB | 舊欄位整併資料；id 主鍵 | `NjsSeedling\Fulldata` 有定義，現行檢視／下載未使用 |
| 待確認 | `fulldata_ori` | InnoDB | 與 fulldata 同結構；id 主鍵 | 目前程式未引用；可能為原始資料表，匯入來源待確認 |

字元集：全部為 utf8mb4。

## 關聯

本資料庫各表未建立資料庫外鍵。下列為程式或資料欄位的值對應，不代表資料庫強制約束。

```text
quadrats.quadrat ──→ seedling_individuals.quadrat               以值對應，無 FK
seedling_individuals.tag ──→ seedling_records.tag               以值對應，無 FK；個體 tag 未強制唯一
censuses.census ──→ seedling_records.census                     以值對應，無 FK；設定 census 未強制唯一
spinfo.csp ──→ seedling_individuals.standard_species_name       以中文名對應，無 FK
spinfo.spcode ──→ seedling_individuals.spcode                   migration 回填，無 FK
spinfo.tai2_spcode ──→ plant_catalog 名錄代碼                   共用名錄匯入用，無跨庫 FK
```

現行檢視與下載直接連接本地五表，不會在每次查閱時查詢 `plant_catalog`。共用名錄的連動是既有回填及名錄匯入流程，詳見[物種連結規範](../../shared/species-linking.md)。

各表均無 `deleted_at`，現有研究 Model 亦未使用 `SoftDeletes`。

## `censuses`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `census` | int | NN | 索引 | 依年月排序，自 1 開始；資料庫未設唯一鍵 |
| `ym` | varchar(7) | NN | 索引 | 原始年月字串，例如 2009/10 |
| `year` | smallint | NN | 索引 | 調查年份 |
| `month` | tinyint | NN |  | 調查月份 |
| `note` | varchar(255) | N，預設 NULL |  | 備註 |
| `updated_at` | timestamp | N，預設 `CURRENT_TIMESTAMP`，更新時自動刷新 |  | 更新時間 |

## `quadrats`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `plot_name` | varchar(255) | N，預設 NULL |  | 樣區名稱 |
| `quadrat` | varchar(255) | NN | UNIQUE | 樣方編號，具唯一鍵 |
| `coord_x` | varchar(255) | N，預設 NULL |  | 來源 X 座標文字；單位／原點待確認 |
| `coord_y` | varchar(255) | N，預設 NULL |  | 來源 Y 座標文字；單位／原點待確認 |
| `direction` | varchar(255) | N，預設 NULL |  | 來源方位文字 |
| `updated_at` | timestamp | N，預設 `CURRENT_TIMESTAMP`，更新時自動刷新 |  | 更新時間 |

## `seedling_individuals`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `tag` | varchar(255) | NN |  | 個體編號；註解稱來自 fulldata.seedling_no；無唯一鍵，可能重複，見[查核事項與待確認](#查核事項與待確認) |
| `recorded_species_name` | varchar(255) | N，預設 NULL |  | 原紀錄物種名稱；舊註解指向不存在的 fulldata.species_name，與現有 csp 的映射待確認 |
| `standard_species_name` | varchar(255) | N，預設 NULL |  | 整理後中文名，現行以此對應 spinfo.csp；舊註解稱來自 species_code／Species2，實際來源欄名與轉換待確認 |
| `spcode` | varchar(50) | N，預設 NULL | 索引 | 2026-08-27 migration 依 standard_species_name 對應本地 spinfo.csp 回填的物種碼；目前下載仍取 spinfo.spcode |
| `quadrat` | varchar(255) | N，預設 NULL |  | 所屬樣方，以值對應 quadrats.quadrat |
| `origin_status` | varchar(255) | N，預設 NULL |  | 首次記錄的來源狀態：Ad 前生苗／Ne 新生苗／X 漏做（依來源欄位註解） |
| `updated_at` | timestamp | N，預設 `CURRENT_TIMESTAMP`，更新時自動刷新 |  | 更新時間 |

## `seedling_records`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `tag` | varchar(255) | NN | UNIQUE（tag＋census） | 對應個體編號；唯一鍵為 tag＋census，不是單獨 tag |
| `census` | int | NN | UNIQUE（tag＋census） | 期次；對應 censuses.census，但無 FK |
| `survey_date` | date | N，預設 NULL |  | 實際完整調查日期；註解記載由 year、month_no、survey_day 組合；下載標頭 survey_day 實際輸出此欄 |
| `status` | varchar(255) | N，預設 NULL |  | 狀態代碼，如 A、R、C、M1–M3、D1–D3；完整代碼釋義待確認，不能套用福山代碼 |
| `height` | decimal(8,2) | N，預設 NULL |  | 苗高（來源 height_cm，cm）；999 是否特殊值待確認 |
| `cotyledon` | int | N，預設 NULL |  | 子葉數；NULL 與 0 不同 |
| `leaf` | int | N，預設 NULL |  | 葉片數；NULL 與 0 不同 |
| `leaf_eaten_percent` | decimal(5,2) | N，預設 NULL |  | 葉片被食比例（%） |
| `leaf_covered_percent` | decimal(5,2) | N，預設 NULL |  | 葉片被覆蓋比例（%） |
| `disease_spot_percent` | decimal(5,2) | N，預設 NULL |  | 病斑比例（%） |
| `death_cause` | varchar(255) | N，預設 NULL |  | 來源死亡原因文字；非統一枚舉，完整代碼表待確認 |
| `photo_no` | varchar(255) | N，預設 NULL |  | 來源照片編號；現行全部資料下載未列此欄 |
| `remark` | varchar(255) | N，預設 NULL |  | 調查備註 |
| `location_n` | varchar(255) | N，預設 NULL |  | 來源 LocationN／位置補充資訊；內容格式與座標意義待確認 |
| `updated_at` | timestamp | N，預設 `CURRENT_TIMESTAMP`，更新時自動刷新 |  | 更新時間 |

## `spinfo`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN，自動遞增 | PK | 資料列識別碼 |
| `csp` | varchar(255) | NN | UNIQUE | 本地整理後中文物種名，與個體 standard_species_name 連接 |
| `spcode` | varchar(255) | NN | UNIQUE | 本地研究物種代碼；現行下載取此欄 |
| `tai2_spcode` | varchar(50) | NN |  | TAI2／共用植物名錄對應碼；由自動與人工確認 migration 回填，用於南仁山樣區名錄匯入 |
| `updated_at` | timestamp | N，預設 `CURRENT_TIMESTAMP`，更新時自動刷新 |  | 更新時間 |

## `fulldata`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | int | NN | PK | 資料列識別碼 |
| `plot_name` | varchar(255) | N，預設 NULL | 索引（plot_name＋quadrat） | 樣區名稱 |
| `coord_x` | varchar(255) | N，預設 NULL |  | 原始 X 座標文字；單位／原點待確認 |
| `coord_y` | varchar(255) | N，預設 NULL |  | 原始 Y 座標文字；單位／原點待確認 |
| `direction` | varchar(255) | N，預設 NULL |  | S/N/W/E 方位 |
| `ym` | varchar(255) | N，預設 NULL |  | 年月，原始格式如 2009/10 |
| `year` | varchar(255) | N，預設 NULL | 索引（year＋month_no） | 年份 |
| `month_no` | varchar(255) | N，預設 NULL | 索引（year＋month_no） | 月份數字 |
| `survey_day` | varchar(255) | N，預設 NULL |  | 原始調查日文字；與年月組合後才是 seedling_records.survey_date |
| `seedling_no` | varchar(255) | N，預設 NULL |  | 原始小苗編號文字；對應個體 tag |
| `status` | varchar(255) | N，預設 NULL |  | 原始狀態字串；空字串在正式紀錄為 NULL |
| `csp` | varchar(255) | N，預設 NULL | 索引 | 原始中文種名欄位；與整理後名稱的完整轉換來源待確認 |
| `height_cm` | varchar(255) | N，預設 NULL |  | 原始苗高（cm）文字；非數值型態 |
| `cotyledon_count` | varchar(255) | N，預設 NULL |  | 子葉數量 |
| `leaf_count` | varchar(255) | N，預設 NULL |  | 葉片數量 |
| `leaf_eaten_percent` | varchar(255) | N，預設 NULL |  | 葉子被吃(%) |
| `leaf_covered_percent` | varchar(255) | N，預設 NULL |  | 葉子被覆蓋(%) |
| `disease_spot_percent` | varchar(255) | N，預設 NULL |  | 病斑比例（%） |
| `death_cause` | varchar(255) | N，預設 NULL |  | 死亡原因 |
| `photo_no` | varchar(255) | N，預設 NULL |  | 原始照片編號 |
| `remark` | varchar(255) | N，預設 NULL |  | 原始備註 |
| `location_n` | varchar(255) | N，預設 NULL |  | 原始 LocationN；內容格式待確認 |
| `growth_form_type` | varchar(255) | N，預設 NULL |  | 依來源欄位註解：H 草本／W 木本／L 藤本 |
| `seedling_origin_first_month` | varchar(255) | N，預設 NULL |  | 依來源註解：Ad 前生苗／Ne 新生苗／X 漏做，首次記錄狀態 |
| `seedling_origin_all_months` | varchar(255) | N，預設 NULL |  | 依來源註解：Ad／Ne／X，所有月份記錄狀態 |
| `vine_herb_flag` | varchar(255) | N，預設 NULL |  | 藤草本標記；完整值定義待確認 |
| `quadrat` | varchar(255) | N，預設 NULL | 索引（plot_name＋quadrat） | 原始樣方編號 |
| `species2` | varchar(255) | N，預設 NULL |  | 原始 Species2 欄位；舊註解稱物種代碼，與整理後中文名的轉換待確認 |
| `yyyy_mmm` | varchar(255) | N，預設 NULL |  | 年月，格式如 2009_Oct |
| `month_text` | varchar(255) | N，預設 NULL |  | 月份英文縮寫 |

## 停用、備份及未使用資料表

- `fulldata_ori`：與 `fulldata` 的欄位、型態、空值、預設、索引及欄位註解相同；未驗證逐列內容相同。使用者指出此表可能為原始資料表。2026-12-17 查核目前程式、路由、migration 與可查得的 Git 歷史，未找到建立或寫入 `fulldata_ori` 的上傳／匯入程式；南仁山小苗 Controller 現有及歷史版本僅有相關文件、檢視與下載功能。Docker 初始化腳本可匯入整庫 `njs_seedling.sql`／`.sql.gz`，但這不能證明此表最初如何產生。暫記為可能的原始資料表，仍需原始匯入腳本或人工確認，不能直接認定為備份或可刪除資料。

## 查核事項與待確認

- 個體 tag 與 censuses.census 均未設唯一鍵；目前以 tag 連接的檢視與下載，遇到重複 tag 會擴增列數，重複個體須先人工確認，不自行合併。
- 正式紀錄量測欄位的 NULL 為缺值，不補 0；height=999 的意義不得自行推定。
- 個體表舊註解所稱 `fulldata.species_name`／`species_code` 在目前表中不存在；僅有 csp／species2 等來源欄位，需確認歷史整理腳本與映射。
- [資料檢視](data-viewer.md)及[資料下載](data-download.md)概述物種與 plant_catalog 連動；目前查詢實際取本地 spinfo，並非直接跨庫查詢。下載標頭 survey_day 實際為完整 survey_date，與舊整併表「日」欄位不同；此處記錄現況，未變更既有輸出。
- 待確認：
  - 重複個體 tag 的處理方式。
  - 舊欄位註解與來源映射。
  - 狀態／死亡原因／LocationN、來源座標及特殊值定義。
  - `fulldata_ori` 是否為原始資料表及其匯入來源（目前及可查得歷史程式未找到上傳／匯入實作），以及其他未使用表用途。
  - `njs_seedling` 正式資料表、主鍵與 census 定義。
