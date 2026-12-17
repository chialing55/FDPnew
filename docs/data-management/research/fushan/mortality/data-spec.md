# 福山死亡率調查資料說明

> 文件維護日期：2026-12-17

本文件說明死亡率調查長期使用的資料模型、雙次輸入工作表、識別鍵與欄位代碼。操作方式見[資料輸入](data-entry.md)，歷史來源檔處理見[資料上傳](data-upload.md)，正式匯入見[資料處理](data-processing.md)。

各資料表實際結構、鍵值、空值與預設值見[資料字典](data-dictionary.md)。

## 一、調查範圍

- 系統以 census 與調查年度管理各次樹木健康及死亡率調查。
- `stemid` 是植株枝幹的主要識別鍵；同一 stem 可在多個 census 具有調查紀錄。
- 調查內容包括日期、團隊、Status、Mode、DBH、存活長度、分枝、受光、傾斜、藤本與健康欄位，以及標準備註和植株背景更正。
- 每次調查採第一次、第二次獨立輸入，比對相符後才匯入正式資料。

## 二、調查設定與個體資料

### `censuses`

保存 census、`survey_year`、是否調查 DBH、DBH 參考 census 及來源資料批次。建立工作表、紀錄紙、輸入驗證與正式匯入都依此設定判斷目標 census。

### `tree_individuals`

以 `stemid` 保存個體是否仍啟用及個體層級備註。正式 census 紀錄、背景更正及後續工作表都須能連回此表。

### 調查團隊

Team 屬於指定 census，由人員名單組成。輸入資料的 `team_id` 必須存在且屬於目前 census。

## 三、雙次輸入工作表

| 頁面 | 工作資料表 | 用途 |
| --- | --- | --- |
| 第一次輸入 | `record1` | 第一份獨立輸入 |
| 第二次輸入 | `record2` | 第二份獨立輸入 |

兩張表由同一調查清單建立，包含 census、map、20×20 與 10×10 位置、stemid、物種、座標及前次 DBH 等背景資料。調查員填寫本次日期、團隊、Status、Mode、DBH、健康欄位、備註與背景更正。

工作表不是正式資料；兩表必須只包含目標 census，且 Status 均完成後才能比對。正式匯入完成後，`record2` 依 census 備份，`record1／2` 清空。

## 四、正式資料

### `census_records`

每一列代表某個 `stemid` 在指定 census 的正式調查結果，主要欄位包括：

- census、map、date、dbh。
- status、mode、living_length、branches、illumination、leaning。
- liana、fungi、wounded_stem、deformity、rotten、leaves、leaf_damage。
- team_id、created_by、updated_by。

### `census_record_comments`

將工作表的 `comments_json` 拆成多筆標準備註選項與補充文字，依 `census_record_id`、選項及順序保存。

### `stem_corrections`

保存 `stemid` 的背景資料更正，包括更正類型、欄位、修改前後值、原因、狀態、套用時間及操作者。它是更正紀錄，不應直接被當成本次健康量測欄位。

## 五、Status 與 Mode

| Status | 用途 |
| --- | --- |
| `OK` | 正常存活調查 |
| `A` | 存活但有特殊生長模式或情況 |
| `D` | 死亡 |
| `X` | 依調查規則標示的排除或特殊狀態 |
| `NF` | 未找到 |

Mode 使用 `S`、`B`、`U` 的合法組合，或在無法判定時使用 `?`。`OK`、`NF` 不填 Mode；`A` 且 Mode 含 `B` 時需填存活長度，Mode 含 `U` 時需填傾斜程度。完整組合以[資料輸入驗證](data-entry-validation.md)為準。

## 六、量測與健康欄位

- DBH 只在 Status `A` 或 `OK` 使用；`OK` 時必填。小於前次 DBH 時須記錄原因。
- Branches 與 Leaves 使用 0–100；Illumination 使用 0–5；Leaning 使用 10–150。
- Liana 使用 `L`、`S` 或 `LS`。
- Fungi 與 Leaf damage 使用 1 表示有紀錄。
- Wounded stem、Deformity 與 Rotten 使用 1–3。
- 空白、0 與不適用的意義不同，不得在整理或下載時一律互換。

## 七、備註與背景更正

- 標準備註與補充文字先保存在工作表 `comments_json`，正式匯入後拆入 `census_record_comments`。
- 位置、標牌、物種或其他背景資料更正保存在 `stem_corrections_json`，正式匯入後寫入 `stem_corrections`。
- 備註例外可影響欄位驗證，但必須留下可判讀原因；不能只為通過驗證而選取。

## 八、資料完整性

- `tree_individuals` 中的 stemid 與正式、工作資料須一致。
- 同一 stemid、census 只能有一筆正式 `census_records`。
- census、調查年度、工作表日期年份及 Team 所屬 census 必須相符。
- record1、record2 比對相符後才可匯入；匯入後備註與背景更正筆數須能追溯。
- 正式資料修改功能完成前，不直接以 SQL 更改個別正式紀錄；必要更正須保留備份與異動原因。

## 九、相關文件

- [相關文件](related-documents.md)：紀錄紙與工作流程紀錄。
- [資料上傳](data-upload.md)：既有來源檔與原始資料整理。
- [資料輸入](data-entry.md)：雙次輸入、欄位及比對。
- [資料處理](data-processing.md)：正式匯入與資料修改規劃。
- [資料檢視](data-viewer.md)及[資料下載](data-download.md)：正式資料查閱與輸出。
- [程式維護對照](technical-maintenance.md)：程式、資料表與共用元件。
