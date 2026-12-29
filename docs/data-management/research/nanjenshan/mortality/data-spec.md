# 南仁山樹木健康資料說明

> 文件維護日期：2026-12-23

本文件說明樹木健康調查的資料分層、正式資料表、狀態與欄位儲存方式。欄位定義、代碼與清理規則見[調查欄位說明](field-definitions.md)，歷史資料建置流程見[資料上傳](data-upload.md)。各資料表的實際型態、鍵值與預設值見[資料字典](data-dictionary.md)。

## 一、調查範圍

- 資料庫：`njs_mortality`。樣區為欖仁溪（Lan）、南仁山樣區 I（NanI），共用同一套資料表，以 `plots` 區分。
- 每年調查一次，調查對象為分枝（TAG-b）。同一 TAG 可有多個分枝。
- 2022–2026 年為歷史資料，由原始 CSV 一次匯入；2027 年起以雙次輸入登打。
- 2027 年沿用現有名單；2028 年起重新取樣，預計與福山死亡率相同，取樣名單資料表屆時再增加（見[待確認事項](#八待確認事項)）。

## 二、資料分層

1. **raw 原始資料**：2022–2026 年原始 CSV（`Compile_CCK/{Lan,NanI}_{年度}.csv`）每個檔案一張資料表，逐列保存原值，不改寫。2022–2025 年的整理檔（LAN、NAN1 xlsx）不進 raw，只用來產生個案修正與驗證 cleaned。
2. **cleaned 修改後資料**：由全部 raw 重建，先套用個案修正（2022–2025 採 xlsx 整理值），再執行[調查欄位說明](field-definitions.md)的清理規則，衝突時以規則為準；是正式資料的建立來源。只用於歷史資料匯入，不包含之後的資料修改。
3. **正式資料**：樣區、植株、分枝與年度記錄，供輸入、檢視、資料修改與下載使用。

2026 年需逐筆回查的資料先依規則匯入，再於系統資料修改逐筆處理；影響下一年度名單的存活狀態須在產生 2027 年記錄紙前處理完。

## 三、raw 與 cleaned

### raw 資料表

參考福山死亡率的原始資料表，每個原始檔一張：`raw_lan_2022`～`raw_lan_2026`、`raw_nani_2022`～`raw_nani_2026`，共 10 張。

- 欄位依該檔表頭順序建立，全部以文字保存原值；各年欄名不同，各表欄位也不同。欄名轉為英文代號，與原始表頭的對照寫在資料字典。
- 另有 `id` 與 `source_row`（來源列號，不含表頭）。
- 重新上傳某檔時，整張取代該表，再重建 cleaned。

### `cleaned_rows`

- `raw_table`、`raw_id`：來源 raw 表與列；個案補建列（例：NanI 2023 年 6 筆缺列）為 NULL。
- 樣區、年度、TAG、b、座標、樹種名、POM19、DBH，以及第四節 `stem_records` 的全部觀察欄位。
- 個案刪除的列（例：Lan 16630-1、NanI 53145-2／5／6）不進 cleaned。

### `cleaning_changes`

重建 cleaned 時一併重建，每筆修改一列：`cleaned_row_id`（刪除列為 NULL）、`raw_table`、`raw_id`、欄位、原值、新值、類型（規則／個案）、規則或個案代碼、原因。用來追溯每筆修改，並與 xlsx 整理結果核對。

正式資料建立後，cleaned 與 `cleaning_changes` 不再更動。之後的修改（含 2026 年回查）直接改正式資料，並依[資料修改介面規範](../../../interface-specs/data-editing.md#十五修改紀錄與稽核)保存修改紀錄。

## 四、正式資料表

### `plots`

- `id`、`code`（`Lan`、`NanI`）、`name`（欖仁溪、南仁山樣區 I）、`sort_order`。

### `trees`（植株）

- `id`、`plot_id`、`tag`。
- `x1`、`y1`、`x2`、`y2`：樣區座標；各年不同者依多數年度修正。
- `spcode`：連結 `plant_catalog.site_species`（`site = nanjenshan`）；對不到時為 NULL。
- `species_name`：清理後的中文名，保留以便追溯與顯示。
- `note`、timestamps。

`plot_id + tag` 唯一。

### `stems`（分枝）

- `id`、`tree_id`、`branch_no`（b）。
- `pom19`、`dbh`：原始檔的 POM19、DBH（2022 年欄名 D19）背景值，不清理；原為 `-` 者為 NULL。各年不同者（Lan 3 個分枝）列個案確認。
- `note`、timestamps。

`tree_id + branch_no` 唯一。

### `stem_records`（年度記錄）

每一列為某分枝在某年度的調查結果。

| 欄位 | 對應欄位說明 | 儲存 |
| --- | --- | --- |
| `stem_id`、`survey_year` | — | 唯一鍵 |
| `whole_status` | 整株存活狀態 | `A`、`D1`… 、`M1`…，字串 |
| `branch_status` | 分枝存活狀態 | 同上 |
| `living_length` | 分枝存活長度 | 可輸入至小數第二位，顯示時不補 0；分枝 D、M 為 NULL |
| `stem_form` | 主軸形態 | `S`、`B`、`U`、`P`、`U/B`、`P/B` |
| `break_height` | 主軸斷點離樹基距離 | 可輸入至小數第二位，顯示時不補 0；形態為 S、P、U 時為 NULL，顯示為 N |
| `leaning` | 主軸偏斜 | 整數（度） |
| `abnormal_growth` | 異常增生度 | 整數 % |
| `branch_crown` | 枝冠完整度 | 整數 % |
| `leaf_crown` | 葉冠完整度 | 整數 % |
| `direct_light` | 葉冠直射光照度 | 整數 % |
| `climber_type` | 纏繞植物類別 | `L`、`V`、`S`、`N` 及以 `/` 分隔的組合，保留原順序 |
| `climber_cover` | 纏繞植物覆蓋度 | 整數 % |
| `crown_vine_cover` | 樹冠被藤覆蓋度 | 整數 %；2022 年為 NULL |
| `fungi` | 真菌感染有無 | 0、1；2022–2024 年由感染程度轉換 |
| `insect` | 昆蟲感染有無 | 0、1；原始 CSV 無此欄的年度為 NULL |
| `note` | Note | 只存當年度備註 |
| `survey_date`、`surveyor`、`recorder`、`photographer` | 調查日期與人員 | 有記錄才填；2026 年 Lan 的民國日期轉為西元 |
| `created_by`、`updated_by`、timestamps | — | — |

不保存 Tag-B 死狀（2025 年起不調查，原值留在 raw），也不保存前一年備註（如 2026 年檔案的「Note 2025」）。

## 五、狀態與空值

- 存活狀態以字串保存，代碼與次數規則見[欄位檢核規則](field-definitions.md#欄位檢核規則)。
- 整株存活狀態依記錄紙保存在每一分枝的年度記錄。同一 TAG 同年度各分枝的整株狀態必須相同；歷史資料不一致者依[清理規則](field-definitions.md#歷史資料清理規則20222026)統一，新輸入資料於輸入檢核阻擋。
- 分枝狀態為 D、M 時，觀察欄位為 NULL。2022–2025 年死亡當年仍有調查的分枝保留原值，判斷方式見[歷史資料清理規則](field-definitions.md#歷史資料清理規則20222026)。
- NULL 表示未調查或不適用；0 是實際記錄值，兩者不互換。

## 六、名單與退出

- 分枝最近一次狀態達第 3 次 D 或 M（D3、M3 或以上）時，不列入下一年度清冊；歷年資料仍保留，不刪除。
- 例外：整株為 A 時，主幹不論分枝狀態為 D 幾，都保留在清冊。主幹為 b = 0；沒有 b = 0 的 TAG（NanI 15 個，例：52900、A47898）以編號最小的分枝代替，不補建 b = 0。
- 退出由年度記錄推算，不另建退出資料表。

### 記錄紙與輸入表單（2026-12-23 決議）

採哈盆溪每木的作法（[共用流程方式 A](../../shared/record-paper-and-entry-preparation.md#方式-a直接查來源)）：

1. 記錄紙與 `record1`／`record2` 使用同一套名單規則，從正式資料產生。記錄紙隨時可下載，不建立或改寫工作表。
2. 管理員於第一次輸入建立本年度輸入表單，一次建立 `record1`、`record2`。
3. 紙本必須與 `record1` 一致：會影響名單或前次資料的修改（含 2026 年回查）應在建立輸入表單前完成；建立後原則上不改這些正式資料。
4. 建立後若仍需修改，改完須重新建立輸入表單。只有在 `record1`、`record2` 都尚未輸入任何資料時可以重新建立（本次調查欄、調查日期、新增列或特殊修改任一項有值即視為已輸入）；開始輸入後不得重建，修改留待下一年度名單。重建規則見[共用流程](../../shared/record-paper-and-entry-preparation.md#重新建立輸入表單)。

## 七、樹種連結

1. 以中文名比對 `plant_catalog.site_species`（`site = nanjenshan`）的 `csp`，取得 `spcode`。
2. 亂碼名稱依名錄修正（例：白?桕 → 白桕），列入個案修正。
3. 對不到名錄的名稱先匯入，`spcode` 為 NULL，保留 `species_name`，之後再處理。
4. 實際出現的物種建立 `species_research_links`（`site = nanjenshan`、`research_code = mortality`），依[新研究物種資料連結流程](../../shared/species-linking.md)處理。

## 八、待確認事項

- 2028 年重新取樣：預計與福山死亡率的取樣方式相同，屆時再增加取樣名單資料表。現有植株、分枝與年度記錄的結構不受影響，本次實作不需處理。
