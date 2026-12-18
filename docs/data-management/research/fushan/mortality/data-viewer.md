# 福山死亡率調查資料檢視

> 文件維護日期：2026-11-20

本頁檢視已匯入 `fs_mortality.census_records` 的正式單次 census 調查資料。第一次與第二次輸入使用的 `record1`、`record2` 不會直接顯示；須先完成雙次輸入比對及資料匯入大表。

## 頁面資訊

頁面顯示最新調查年度、目前篩選結果總筆數及每頁資料。預設每頁 50 筆，依 map、20×20 樣區座標、10×10 子樣區座標、census 與 `stemid` 排序；map 改變時以較粗的分隔線區分。

## 篩選方式

| 類型 | 欄位 | 操作方式 |
| --- | --- | --- |
| 選項 | map、年度、qx、qy、Status、Mode、Illumination、Liana、Fungi、Wounded stem、Deformity、Rotten、Leaf damage | 從目前資料產生的選項中選擇；`all` 表示不限制 |
| 文字建議 | `stemid`、物種 | 可輸入部分文字；`stemid` 比對包含文字，物種可依物種代碼或中文種名查詢 |
| 數值 | DBH、Branches、Leaves | 選擇 `>`、`≧`、`=`、`≦`、`<` 並輸入數值 |

每次變更條件後會重新查詢並回到第 1 頁。各欄的選項會配合其他已套用條件更新；沒有結果時仍應顯示總筆數與空資料狀態。

## 顯示欄位

| 欄位 | 來源與說明 |
| --- | --- |
| map、year、date、stemid | 正式調查紀錄；year 由 census 設定取得 |
| csp、qx、qy | 以 `stemid` 的主幹 Tag 對應福山每木 `base`，物種中文名再由植物名錄取得 |
| DBH、Status、Mode | 本次調查的直徑、狀態及死亡／枝幹模式 |
| Living length、Branches、Illumination、Leaning | 存活長度、分枝、光度及傾斜紀錄 |
| Liana、Fungi、Wounded stem、Deformity、Rotten | 藤本、菌類、受傷、變形與腐朽紀錄 |
| Leaves、Leaf damage | 葉量及葉片受害紀錄 |
| comments | 將該筆調查的標準備註選項與補充文字依排序合併，以「；」分隔 |

## 判讀注意事項

- 先確認年度、map 與樣區範圍，避免把不同 census 的紀錄混在一起判讀。
- `NULL` 或空白可能表示未調查、未記錄或不適用，不可一律轉成 0。
- Fungi 與 Leaf damage 顯示 1 或 0；仍須配合 Status、Mode 與備註判讀。
- 中文種名由目前的植物名錄對照，可能與歷史調查當時使用的名稱不同。
- 備註可能包含多個標準選項與補充文字，不宜只用整段文字進行分類分析。
- 畫面與紀錄紙不符時，先確認年度、資料匯入大表狀態、基本資料對應及備註例外。

## 共用介面

本頁依[資料檢視介面規範](../../../interface-specs/data-viewer.md)實作，使用共用的分頁、下拉選單、文字建議清單及數值篩選 partial。實際程式與資料表對照見[死亡率調查程式維護對照](technical-maintenance.md)。

## 待辦事項

- [ ] 核對資料檢視是否要補用共用摘要、排序表頭與樣式 partial；若死亡率維持固定排序，應在共用規格與程式維護對照中明確標示為工作項目差異。
