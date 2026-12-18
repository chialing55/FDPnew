# 福山死亡率調查資料下載

> 文件維護日期：2026-11-20

資料下載開放給具有死亡率工作項目權限的使用者。頁面提供正式死亡率調查紀錄與樹木個體基本資料；兩個檔案皆為含 UTF-8 BOM 的 tab 分隔文字檔，第一列為英文欄名。

## 下載項目

### 調查資料

- 檔名：`mortality_census_records.txt`
- 資料來源：`fs_mortality.census_records`，連接 `censuses` 取得 `survey_year`。
- 備註來源：`census_record_comments` 連接 `comment_options`，同一筆調查的多項備註以「；」合併。
- 內容涵蓋所有已匯入的 census，不是只下載畫面所顯示的最新年度。

欄位依序為：

`id`、`census`、`survey_year`、`date`、`stemid`、`dbh`、`status`、`mode`、`living_length`、`branches`、`illumination`、`leaning`、`liana`、`fungi`、`wounded_stem`、`deformity`、`rotten`、`leaves`、`leaf_damage`、`comments`。

### 個體資料

- 檔名：`mortality_tree_individuals.txt`
- 資料來源：`fs_mortality.tree_individuals`。
- 物種與位置：依 `stemid` 的主幹 Tag 連接福山每木 `base`，再連接 `plant.catalog.site_species` 與 `taiwan_checklist` 取得名稱。

欄位依序為：

`id`、`stemid`、`spcode`、`chname`、`family`、`scientific_name`、`qx`、`qy`、`subqx`、`subqy`、`x`、`y`。

## 檔案產生方式

- 頁面會先檢查正式表是否有資料；沒有資料時對應按鈕顯示「尚無資料」。
- 調查資料與個體資料均分批讀取，每批 1,000 筆後串流輸出，不會先把整份檔案載入記憶體。
- 日期輸出為 `YYYY-MM-DD`；數值移除不必要的尾端 0；資料庫空值輸出為空欄。
- 下載頁依正式調查資料顯示最早至最晚的 `survey_year` 範圍；下載檔涵蓋此範圍內所有已匯入的 census。

## 兩份資料的連接

調查資料與個體資料以 `stemid` 連接，不可使用列序、中文名或學名連接。同一植株可能包含多個枝幹，因此 `stemid` 是枝幹層級識別；分析植株層級結果前，須另外確認主幹與分枝的整理規則。

## 欄位判讀

- `id` 是各資料表的資料列識別碼，不代表個體編號或時間順序。
- `census` 是調查期次，須搭配 `survey_year`，不可直接當作西元年份。
- Status、Mode、DBH 與健康欄位定義依[資料輸入](data-entry.md)及[資料輸入驗證](data-entry-validation.md)。
- `comments` 是標準備註與補充文字合併後的顯示值，分析前宜拆分並人工檢查。
- 空白可能表示未調查、未記錄或不適用，不可直接補為 0、沒有或死亡。
- 物種名稱採下載當下可對應的植物名錄；歷史資料使用的名稱可能不同。

## 下載後管理

- 保存下載日期、系統版本及資料用途；若用於可重現分析，另保存檔案雜湊值。
- 兩份資料應作為同一批下載保存，避免不同時間下載造成名稱或正式資料版本不一致。
- 下載資料含完整個體與調查資訊，轉交或公開前須依研究資料管理規範確認授權。

實際 route、控制程式、查詢及串流方法見[死亡率調查程式維護對照](technical-maintenance.md)。

## 待辦事項

- [ ] 在下載說明中明確區分空白、0、不適用與未調查。
