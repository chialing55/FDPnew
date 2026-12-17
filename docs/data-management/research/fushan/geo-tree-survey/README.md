# 福山｜GEO-TREES

> 文件維護日期：2026-12-17

管理福山第五次每木調查中配合 GEO-TREES 的輸入、比對與檢視。

## 文件目錄

- [資料字典](data-dictionary.md)：本機全部資料表結構、鍵值、關聯與待確認事項。

1. [GEO-TREES 資料說明](data-spec.md)
   - `census5_part`、雙次輸入工作表與識別鍵
   - Status、Code、DBH、POM、特殊修改與資料產製狀態
2. [相關文件](related-documents.md)
   - [調查紀錄紙](related-documents.md#調查紀錄紙)
   - [資料來源與顯示轉換](related-documents.md#資料來源與顯示轉換)
   - [輸出樣區與排除條件](related-documents.md#輸出樣區與排除條件)
   - [`census5_part` 產生方式](census5-part.md)
3. [資料輸入](data-entry.md)
   - [整體流程](data-entry.md#整體流程)
   - [輸入注意事項](data-entry.md#輸入注意事項)
   - [第一次輸入與第二次輸入](data-entry.md#第一次輸入與第二次輸入)
   - [輸入欄位](data-entry.md#輸入欄位)
   - [資料輸入驗證](data-entry-validation.md)
   - [資料比對](data-entry.md#資料比對)
4. [資料處理](data-processing.md)（選配、限管理員）
5. [資料檢視](data-viewer.md)
6. [資料下載](data-download.md)（具有 GEO-TREES 工作項目權限者）

## 資料與文件

- 主要資料庫：`fs_geo_tree_survey`。
- 初始資料由福山每木整理為 `census5_part`，再建立雙次輸入表。
- [`census5_part` 產生方式](census5-part.md)

## 待辦事項

- [ ] 確認[資料字典](data-dictionary.md#查核事項與待確認)中 h1／h2 的定義、單位及 tofix 舊代碼釋義。
- [ ] 補上比對通過後的核准狀態、正式資料產製及防止未完成資料被匯出的流程。
- [ ] 補上正式資料產製與回寫福山每木資料的核准流程。
- [ ] 建立資料下載的完整欄位、格式及比對完成條件。
- [ ] 將 `census5_part` 物種來源由舊 `fs_base.tree_splist` 改為 `plant.catalog.site_species`。
- [ ] 為 `census5_part` 建立可重跑、具 transaction 與結果報告的管理流程。
