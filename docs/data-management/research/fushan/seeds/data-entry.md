# 福山種子雨資料輸入

> 文件維護日期：2026-12-07

本頁說明建立每週 census、輸入 `record1`、驗證與送審的完整流程。送審、補件、管理員審核與結案另見[資料送審與審核](review-workflow.md)。

後台的「資料輸入流程」與「資料輸入注意事項」頁皆依[資料輸入流程與注意事項共用格式](../../../interface-specs/data-entry-notice.md)排列。版型只統一頁首、note、卡片與表格 wrapper，不改變本頁記錄的種子雨專屬輸入規則。

實際資料輸入頁使用 `workspace-content-body--table-width` 置中整張頁面外框，頁首使用 `<x-workspace-page-header>`；建立期次、續輸、最近五次調查、修改調查資料及主輸入區均使用共用 `text_box` 卡片與 `h2 + hr`。主表使用 `<x-data-entry.note>`、`<x-data-entry.handsontable>` 及 `<x-data-entry.pagination-navigation>`，上下儲存按鈕、回饋區、viewport 與分頁按鈕外觀不得在研究頁重複製作。種子雨只保留欄位寬度、排序選單、每頁 29 筆及空白新增表等研究差異。

一般輸入既有資料、一般輸入新增資料、正式資料修改與 UNKNOWN 正式資料修改共用相同儲存回傳格式：`ok`、`status`、`message`、`errors`，並按操作需要附加 `data`、`thispage`、`emptytable`、`inserted_ids`。`status` 使用 `success`、`noop` 或 `error`；前端不得再讀取舊有 `seedssavenote`、`seedssavenote_type` 或 `result: ok/error`。

正式資料修改與 UNKNOWN 正式資料修改另使用 `saved_cells` 標示本次實際寫入的既有欄位，儲存後顯示藍色粗體；一般資料輸入不顯示此狀態。判定來源是儲存服務比較資料庫原值後的結果，不使用 `updated_at`。

正式大表資料修改固定依 `Trap → csp → code` 排序，不提供「輸入順序」或排序切換；資料匯入正式大表後已不再保留可供操作的原始輸入順序。一般資料輸入頁仍可依研究流程保留輸入順序與排序切換。

系統自動建立的 `nothing` 資料，包含匯入正式大表時補齊未出現的 Trap，以及正式資料刪除最後一筆後補回的資料，鑑定者固定為「張楊家豪」。一般人工輸入資料的預設鑑定者維持原研究設定。

## 整體流程

1. 確認目前沒有其他「輸入中」census；已送審批次不會阻擋下一週。
2. 建立下一次收集日期，填入日期、調查人員與備註。
3. 系統建立或開啟該 census 的 `record1` 工作資料。
4. 逐列輸入並儲存；檢查欄顯示每列驗證結果。
5. 修正全部錯誤後按「輸入完成，進行檢查」。
6. 基本資料檢查通過即可送審並開始下一週；人工檢查照片與當週調查資料掃描檔可於送審後補上。送審後由管理員審核結案，才匯入 `fulldata`。

未完成的 `record1` 可稍後繼續；「已儲存」只代表資料進入工作表，不代表已進正式資料。

## 輸入注意事項

- 表格可依輸入順序或 Trap／csp／code 排序，每頁固定顯示至少 29 列；資料不足時以下方空白列補足，也可開啟新空白頁新增資料。
- Trap 儲存時補成三碼；若新增種類不在名錄，先洽管理員處理。
- 不確定種類使用 `UNKUNK`，疑似種類與鑑定線索寫在 note。
- 不需要填寫 seeds、viability 或 fragments 時，可輸入 0 或留白；驗證通過時系統轉為 0。
- 錯誤資料會保留在工作表並顯示 checknote，全部修正前不能送審。
- 表格共同操作方式見[資料輸入介面規範](../../../interface-specs/handsontable.md)。

## 調查日期資料

- 新 census 原則上比前一次收集日相隔 5–10 天，年份須為當年或前一年。
- 系統依實際日期推算歸屬年月 `date1`；跨月時會依收集間隔與每月調查次數判斷歸屬月份。
- period 以 9 月為年度切點：9–12 月使用 `year - 2001`，1–8 月使用 `year - 2002`。
- 調查人員最多由兩個選單與一個文字欄組成，保存為逗號加空格分隔的 workers。
- 管理員可略過尚未開始輸入且沒有正式資料的 census；狀態記為 `not_surveyed`。
- 頁面可修正既有 census 的日期、人員與備註，修改後同步更新衍生日期資料。

## 輸入欄位

| 欄位 | 說明 |
| --- | --- |
| census | 調查期次，由目前待輸入 census 帶入。 |
| trap | 種子網編號，1–107，排除 42；儲存時左側補 0。 |
| csp | 調查使用的種類名稱。 |
| code | 收到材料的類別 1–6。 |
| count | 該類別材料數量，不得為 0。 |
| seeds | 種子數；依 Code 與物種大小填數值、0 或 NA。 |
| viability | 有活性的種子數；依 Code 與物種規則填數值、0 或 NA。 |
| fragments | Code 3 的碎片數量。 |
| sex | 長葉木薑子 Code 6 的花朵性別。 |
| identifier | 鑑定者，預設為黃小俊，可由選單或文字輸入。 |
| note | 疑似種類、鑑定線索與例外說明。 |

## 類別與欄位驗證

### 共通檢查

- census、csp 不得空白；count 不得為 0。
- census、trap、csp、code 的組合不可重複。
- `栲屬`、`薹屬`只允許 Code 6。
- `nothing` 為系統補齊無資料 Trap 使用，通過一般類別檢查。

### Code 1：成熟果實

- 大種子物種的 seeds 不得為 0，且不得小於 count。
- 一般物種 viability 不得空白、不得為 NA，且不可大於 seeds。
- 小種子物種的 seeds、viability 都必須為 NA。
- 九芎、凹葉越橘、五節芒及 `UNKCOM1–3` 的 seeds 填數值，viability 填 NA。
- fragments 應為空白或 0；sex 應空白。

### Code 2：種子

- seeds 不得為 0，且必須等於 count。
- viability 規則與 Code 1 相同。
- fragments 應為空白或 0；sex 應空白。

### Code 3：附屬物或指定碎片

- seeds、viability 應為空白或 0。
- fragments 必須填寫，且不得大於 count。
- sex 應空白。

### Code 4：碎片

- count 必須為 1。
- seeds、viability、fragments 應為空白或 0；sex 應空白。

### Code 5：未成熟果實

- seeds、viability、fragments 應為空白或 0；sex 應空白。

### Code 6：花

- count 必須為 1。
- seeds、viability、fragments 應為空白或 0。
- 長葉木薑子的 sex 只能為 F、M 或 MF；其他種類的 sex 必須空白。

## 輸入完成與送審

- 系統重新驗證整期 `record1`，再批次檢查新 Trap 物種、月份花果紀錄、UNK、名單外種類，以及每週成熟種子活性率是否偏離該物種歷史每週平均超過 10 個百分點。
- 基本資料檢查通過即可送審；照片與當週調查資料掃描檔不阻擋送審。
- `UNK` 開頭或不在種子雨種類名單的資料必須補樣本照片；其他自動檢查由管理員決定是否要求照片。
- 必要照片、人工檢查事項及掃描檔須在管理員結案前完成。進入資料輸入頁時，系統會提醒尚未補齊必要照片的舊期次。
- 送審後 `record1` 保留且鎖定，調查者可繼續建立下一週；管理員結案時才補 `nothing`、寫入 `fulldata` 並依 census 刪除工作資料。
