# 小苗實驗資料說明

> 文件維護日期：2026-11-20

> 分類：資料管理系統／研究工作項目／小苗實驗

本文件說明小苗實驗長期使用的資料結構、狀態、量測值及各實驗差異。各資料表實際欄位見[資料字典](data-dictionary.md)，日常操作見[資料輸入](data-entry.md)，已完成的歷史資料整理與匯入過程見[歷史資料匯入整理](historical-data-import.md)，紀錄紙格式見[相關文件](related-documents.md#紀錄紙檔案)。

## 一、實驗範圍

| 實驗 | 目前狀態 | 日常輸入 | 主要分組 |
| --- | --- | --- | --- |
| 地被實驗第一期 | 已結束 | 不提供 | Plot |
| 地被實驗第二期 | 進行中 | 每月輸入 | 樣區組；資料列保存完整 Plot |
| 溫室實驗 | 進行中 | 每月輸入 | Treatment |

三個資料集共用 `experiments`、`plots`、`individuals` 與 `records` 正式資料模型；欄位是否適用及輸入方式依實驗類型決定。

## 二、資料分層

1. **raw 原始資料**：逐列保存歷史上傳檔案的原值及來源位置，不因後續判定而改寫。
2. **cleaned 修改後資料**：由 raw 產生，套用格式正規化、共用整理規則及已確認的人工修正，是歷史正式資料的建立來源。
3. **正式資料**：由實驗、樣區、個體及每月調查紀錄組成，供日常輸入、檢視與下載使用。

raw 與 cleaned 主要用於歷史來源追溯及必要時重建；日常月份輸入直接依正式資料與固定調查批次作業，不新增 raw 上傳檔。

## 三、正式資料表

### `experiments`

- `id`
- `code`
- `name`
- `description` nullable
- `start_date` nullable
- `end_date` nullable
- `is_active`
- timestamps

### `plots`

- `id`
- `experiment_id`
- `plot_code`
- `density` nullable，使用 unsigned integer
- `note` nullable
- timestamps

`experiment_id + plot_code` 必須唯一。地被實驗以 Plot 為 `plot_code`；溫室實驗以 Treatment 為 `plot_code`。

### `individuals`

- `id`
- `plot_id`
- `individual_no`
- `survey_order` nullable
- `species_id` nullable
- `species_name` nullable
- `start_date`
- `end_date` nullable
- `death_date` nullable
- `note` nullable
- timestamps

規則：

- `plot_id + individual_no` 必須唯一。
- `start_date` 是個體第一次正式出現在調查紀錄中的日期。
- `end_date = NULL` 表示仍需追蹤；有值表示已停止追蹤。
- 個體表不保存原始檔來源欄位，也不使用 `end_reason`。
- 補植苗使用新編號建立新個體，不建立補植關聯資料表。
- 實驗只有香楠與黃杞；正式資料保存 `species_name`，目前不連接物種名錄，`species_id` 保持 NULL。

### `records`

- `id`
- `individual_id`
- `survey_date`
- `survey_period`，固定格式 `YYYY-MM`
- `status`
- `length` nullable
- `cotyledon_count` nullable
- `leaf_count` nullable
- `note` nullable
- `is_backfilled` boolean，預設 `false`
- timestamps

必要限制：

- `survey_period` 由 `survey_date` 的年月產生。
- `individual_id + survey_date` 必須唯一。
- `individual_id + survey_period` 必須唯一，確保同一株每月最多一筆正式紀錄。
- 正式 record 不保存來源檔名、工作表名稱或原始列號。

## 四、調查與狀態

調查原則為每月一次。日常輸入時選擇調查期 `YYYY-MM` 及實際調查日期，只列出尚在追蹤且屬於本期固定名單的個體。

| Status | 定義 | 後續是否追蹤 | 正式量測值 |
| --- | --- | --- | --- |
| A | 存活 | 是 | 實際量測值；補登時為 -1 |
| D | 判斷死亡，但仍看到個體或屍體 | 是 | 適用欄位為 -4 |
| G | 個體與屍體均已消失 | 否 | 適用欄位為 -4 |

正常流程為 `A → D → G`，也允許 `A → G`：

- 第一次 D 設定 `death_date`，但不設定 `end_date`，下期仍需調查。
- 不因連續多次 D 自動結束追蹤。
- D→G 時保留第一次 D 的 `death_date`，以 G 的日期設定 `end_date`。
- A→G 且中間沒有 D 時，G 的日期同時是 `death_date` 與 `end_date`。
- 第一次有效 G 是最後一筆正式調查紀錄。
- 缺少某月紀錄代表資料缺漏，不得自動推定為 D、G 或死亡。

## 五、恢復追蹤與補登

已結束或暫判死亡的個體重新確認為 A 時，必須使用「G 復活／恢復追蹤」流程，不可直接在 G 或 D 後新增一般 A：

1. 找出最後一筆有實際量測的 A。
2. 到本次重新找到的 A 之前，既有 D／G 改為補登 A。
3. 停止追蹤期間缺少的調查期新增補登 A。
4. 補登紀錄不沿用或推測量測值。
5. 清除個體 `end_date` 與先前暫定的 `death_date`。
6. 本次重新找到並實際量測的 A 維持一般紀錄。

補登 A 使用 `status = A`、適用量測欄位為 -1、`is_backfilled = true`；本次實際量測的 A 使用實際值且 `is_backfilled = false`。

## 六、量測識別值

長度（溫室實驗紀錄紙稱高度）單位為公分（cm）。

- 一般 A：保存實際量測值，`is_backfilled = false`。
- 補登 A：適用量測欄位全部為 -1，`is_backfilled = true`。
- D／G：適用量測欄位全部為 -4，`is_backfilled = false`。
- 已完成輸入的適用量測欄位不可為 NULL；NULL 表示資料尚未輸入或不完整。
- 匯出時原樣保留正式資料中的 -1、-4 與實際量測值。

## 七、各實驗欄位與規則

### 地被實驗第一期

欄位為 Date、Plot、No.、Species、長度、葉片數、Status 與備註。

- 沒有子葉數及調查順序。
- `plots.density` 固定為 1。
- `individuals.survey_order` 保持 NULL。
- `records.cotyledon_count` 保持 NULL。
- A 保存長度及葉片數實際值；D／G 的長度與葉片數為 -4。
- 實驗已結束，不建立新的調查批次。

### 地被實驗第二期

欄位為調查順序、Date、Plot、Density、No.、Species、長度、子葉數、葉片數、Status 與備註。

- `survey_order` 必填且大於 0，同一個體各期必須一致。
- `density` 必須是大於 0 的整數，同一 Plot 各期必須一致。
- A 的長度、子葉數、葉片數使用實測值；補登 A 三個欄位均為 -1。
- D／G 的長度、子葉數、葉片數均為 -4。
- 香楠存活紀錄的子葉數固定為 0。
- 黃杞存活紀錄的子葉數最多為 2，且必須與上次相同或減少。

### 溫室實驗

欄位為調查順序、Date、Treatment、No.、Species、長度、葉片數、Status 與備註。

- Treatment 存為 `plots.plot_code`，Treatment 與 No. 共同識別個體。
- `survey_order` 決定 Treatment 與組內個體的輸入順序。
- 子葉數不適用，`records.cotyledon_count` 保持 NULL。
- A 的長度與葉片數必須是非負實測值；補登 A 兩個欄位均為 -1。
- D／G 的長度與葉片數均為 -4。
- 第一次調查可保留 D；D 設定 `death_date` 但不設定 `end_date`。

## 八、正式資料完整性

- 沒有孤立 record。
- 沒有同株同日或同株同月重複紀錄。
- 第一次有效 G 後沒有正式 record；若個體復活，須先完成恢復追蹤處理。
- `survey_period` 與 `survey_date` 的年月一致。
- 補登 A 的適用量測欄位皆為 -1 且 `is_backfilled = true`。
- D／G 的適用量測欄位皆為 -4 且 `is_backfilled = false`。
- 仍在追蹤的個體若缺少某調查期，標示為缺漏資料，不視為死亡。

## 九、相關文件

- [資料字典](data-dictionary.md)：各資料表欄位、型態、鍵值與關聯。
- [歷史資料匯入整理](historical-data-import.md)：一次性的來源檔、raw／cleaned 整理、資料匯入大表流程與既有匯入結果。
- [資料輸入](data-entry.md)：每月調查操作、欄位輸入與完成本期。
- [相關文件](related-documents.md)：紀錄紙、來源與排序說明。
- [資料檢視](data-viewer.md)：資料集、欄位、篩選與排序。
- [資料下載](data-download.md)：輸出格式、資料集與欄位判讀。
- [程式維護對照](technical-maintenance.md)：程式位置、Migration 與部署。
