# 福山種子雨資料下載

> 文件維護日期：2026-11-26

本頁開放給具有種子雨工作項目權限的使用者。三種下載均由 `dateinfo` 的可用 census 選擇起訖範圍，輸出 UTF-8 BOM、Tab 分隔 TXT，並依 census 範圍與下載日期命名。

## 合併檔

- 檔名：`seeds_fulldata_起始census_結束census_YYYYMMDD.txt`
- 來源：`fulldata` left join `dateinfo`。
- 欄位：`fulldata` 研究資料白名單；尾端再加入 dateinfo 現有的日期與歸屬期間研究欄位。
- 排序：census、Trap、csp、code。

此檔適合一般分析；同一 census 找不到 dateinfo 時，日期衍生欄位輸出空白。

## fulldata 資料表

- 檔名：`seeds_fulldata_table_起始census_結束census_YYYYMMDD.txt`
- 來源：`fulldata`。
- 欄位：`census`、`trap`、`sp`、`csp`、`code`、`count`、`seeds`、`viability`、`fragments`、`sex`、`identified`、`identifier`、`note`；只輸出資料表實際存在的欄位。
- 排序：census、Trap、csp、code。

此檔不輸出 `id`、`row_uuid`、`checknote`、更新者、時間戳記及其他流程／維運欄位。

## dateinfo

- 檔名：`seeds_datainfo_起始census_結束census_YYYYMMDD.txt`
- 來源：`dateinfo`。
- 欄位：`census`、日期與歸屬期間、`workers`、`note`；只輸出資料表實際存在的研究欄位。
- 排序：census。
- `status = not_surveyed` 或舊值 `skipped` 的 census 不輸出。
- `status`、審核狀態、掃描檔狀態、更新者、時間戳記及其他流程／維運欄位只供系統篩選，不寫入下載檔。

## 下載後核對

- 確認檔名中的起訖 census 與頁面選擇一致。
- 確認合併檔與原始 fulldata 的資料筆數及欄位用途，不要假設兩者完全相同。
- `nothing` 表示該 Trap 在該 census 沒有分類資料；UNKNOWN 與未鑑定資料須保留 csp、sp、identified 及 note 的原始內容。

## 頁面與欄位說明

- 頁面依[資料下載頁面規範](../../../interface-specs/data-download.md)使用 `--standard`、獨立下載 note、可下載資料卡與欄位說明卡。
- 合併檔、fulldata 資料表與 dateinfo 各有獨立的「資料欄位說明」卡片。
- 欄位名稱與順序由下載頁和匯出程式共用的 `SeedDownloadFieldCatalog` 研究欄位白名單產生；資料表新增欄位不會自動進入下載檔，須先確認是研究資料後再加入白名單。
- `SeedDownloadFieldCatalog` 同時提供資料意義與判讀方式，確保頁面說明與實際匯出欄位一致。
