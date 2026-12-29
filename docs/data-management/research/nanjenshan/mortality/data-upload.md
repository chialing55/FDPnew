# 南仁山樹木健康資料上傳

> 文件維護日期：2026-12-29

選配且限管理員。用於歷史資料（2022–2026）一次性匯入；2027 年起調查資料以[資料輸入](data-entry.md)登打，不再上傳檔案。資料表見[資料說明](data-spec.md)與[資料字典](data-dictionary.md)。

## 歷史資料匯入流程（2026-12-22 決議）

比照福山小苗實驗地被模式：

1. 原始檔（2022–2026 年原始 CSV，不含 xlsx 整理檔）逐列保存為 raw；先套用個案修正，再執行[調查欄位說明](field-definitions.md#歷史資料清理規則20222026)的清理規則（衝突時以規則為準）產生 cleaned，再建立正式資料表。清理規則寫在系統程式中，本機與主機執行同一套。
2. 本機以原始檔反覆匯入驗證；主機部署 migration 後，上傳同一批原始檔重跑並核對筆數。Migration 只建立資料表結構，不搬移資料。

原始資料存於使用者本機，不放入專案；2026-12 的分析用整理程式見 `resources/scripts/nanjenshan_mortality/`，可作為系統清理規則的對照。

## 上傳頁操作

- 位置：南仁山樹木健康 → 資料上傳（`/admin/nanjenshan/mortality/upload`）。頁面依年度並列兩樣區清理前（raw）與清理後（cleaned）的筆數，並顯示修改紀錄與正式資料的目前筆數。
- 一次選取 10 個檔：`Lan_2022.csv`～`Lan_2026.csv`、`NanI_2022.csv`～`NanI_2026.csv`（檔名不分大小寫；UTF-8 或 Big5；單檔上限 20 MB）。少檔、多檔、檔名不符都不受理。
- 表頭須與該檔 raw 資料表的欄位及順序一致（同義欄名見資料字典），各列 Year 須等於檔名年度，同一檔不得有重複 TAG-b。
- 個案修正無法套用（找不到列、原值與預期不同）時整批中止並列出前 10 筆。
- 2026 年檔案的 `Note2025`／`Note 2025` 存入 `previous_note`。
- 以上檢查都在寫入資料庫前完成；通過後在同一個交易內取代全部 raw、重建 cleaned 與 `cleaning_changes`、重建正式資料，任何一步失敗即全部回復。
- 送出後顯示轉圈與「資料上傳與處理中」文字並停用按鈕，直到結果頁載入。
- 完成後回報各階段筆數及新增的研究物種連結數。

### 清理規則說明頁

位置：資料上傳 → 清理規則說明（`/admin/nanjenshan/mortality/upload/cleaning`，限管理員）。依目前已匯入的資料顯示：

- 頁首說明框列出處理原則：與管理者討論後比對原始資料處理，或依據 xlsx 整理檔（列出完整檔名）。
- 各年度清理前後筆數。
- 其後依實際執行順序排列：
  1. 格式轉換；備註只記 0 的筆數由原始資料計算。
  2. 個案修正：先列各項處理方式與筆數的總表，再列明細——已確認個案（取自修改紀錄，一格一列：欄位、原值、修正後）、刪除的資料列（內容取自原始資料，並列出刪除原因）、補上的資料列（內容取自清理後資料，並列出補上原因與如何補）。
  3. 清理規則：各規則的處理方式與筆數，依執行順序。
- 筆數分 Lan／NanI 列出，另列修改格數；一筆指一個分枝一個年度，同一筆可被多項規則處理。

規則說明寫在 `app/Services/NjsMortality/CleaningSummary.php`，清理規則變動時一併更新；未列說明的代碼以代碼顯示。

### 重建限制

正式資料有任何年度記錄已被修改（`stem_records.updated_by` 有值）、已有勾選完成的資料修改項目，或已有 2027 年起的記錄時，不得再上傳重建，以免覆蓋資料修改與新輸入的資料。

## 個案修正資料檔

個案修正存於 `database/data/njs_mortality_case_corrections.json`，由 `resources/scripts/nanjenshan_mortality/export_cases.py` 從原始 CSV 與 xlsx 整理檔產生，不手動編輯：

- 先列[已確認個案](field-definitions.md#已確認個案修正)（`confirmed`），再列 xlsx 對照出的個案（刪除列 `xlsx_delete`、補建列 `xlsx_insert`、存活狀態、999 實際值、觀察值、背景資料等），依檔案順序套用。
- 改值的個案附有套用前應有的原值，原始檔內容與產生資料檔時不同就會中止，避免套到錯的資料。
- 「xlsx 未依規則（參考）」不列入。
- 已確認個案或 xlsx 有變動時，重新執行程式產生資料檔，提交後再上傳。

## 系統清理細則

[清理規則](field-definitions.md#歷史資料清理規則20222026)在系統中的處理方式：

| 項目 | 處理 |
| --- | --- |
| 空值記號 | `-`、`NA`、空白，以及主軸斷點距離的 `N` 轉為 NULL，屬格式轉換，不列入修改紀錄 |
| 備註只記 `0` | 代表無備註，轉為 NULL，屬格式轉換，不列入修改紀錄 |
| 主軸形態組合 | 依規則轉換；`B->S`、`S->B` 的原寫法移入備註 |
| 真菌 | 2022–2024 年感染度大於 0 記 1；2025 年起真菌、昆蟲記大於 1 的數字改為 1，備註註明原值 |
| 纏繞植物類別 | 記數字且覆蓋度為 0 改為 N（D／M 分枝先依下方規則判斷是否為未調查） |
| 復活 | 分枝、整株依序判斷；被改為 A 的列備註加「[原…記 Dn，依 YYYY 年存活改為 A]」，分枝觀察值以復活當年補值 |
| 整株狀態統一、次數重算 | 依規則；2022 年已有次數者沿用 |
| D／M 分枝的觀察欄 | 看整列判斷：只有 0、空值、999 或纏繞植物類別 N 者視為未調查，整列（含昆蟲）轉為 NULL；有其他記錄者整列保留原值 |
| 2022 年樹冠被藤覆蓋度 | 一律 NULL |
| 主軸形態 U 斷點記 0 | 轉為 NULL（N）；P 斷點記 0 者不改 |
| 2022 年主軸形態 S 斷點記 0 | 存活分枝且歷年都沒有斷折（B、U/B、P/B）者轉為 NULL；其他年度及有斷折記錄者不改 |
| P、P/B 偏斜小於 50° | 改為 S、B，備註加「[根露出]」 |
| 調查日期 | 民國年（例：115/3/2）轉為西元 |
| 無法存入欄位型態的值 | 例：斷點記兩個值、偏斜記 N、超出欄位範圍或長度。改為 NULL，原值以「[原{欄位}記 X]」移入備註，於資料修改逐筆處理 |

每筆修改寫入 `cleaning_changes`，記錄類型（`rule`／`case`）、代碼與原因。

### 正式資料建立

- 植株依樣區＋TAG、分枝依 TAG＋b 建立；年度記錄與 cleaned 一對一，`created_by` 為上傳者。
- 植株座標與樹種名、分枝 POM19 與 DBH 取各年度出現最多的值，同數取較近年度。
- 樹種名唯一對到南仁山名錄（`plant_catalog.site_species`，`site = nanjenshan`）的 `csp` 時填入 `spcode`；對不到或同名多碼為 NULL。
- 對到名錄的物種寫入 `species_research_links`（`research_code = mortality`），只新增不刪除。

## 程式位置

- `app/Http/Controllers/Nanjenshan/MortalityUploadController.php`：上傳頁與上傳動作。
- `app/Services/NjsMortality/HistoricalImportService.php`：檔案檢查、raw、cleaned 寫入及正式資料重建。
- `app/Services/NjsMortality/HistoricalDataCleaner.php`：個案修正與清理規則（不讀寫資料庫）。
- `app/Services/NjsMortality/CaseCorrections.php`：讀取個案修正資料檔。
- `app/Services/NjsMortality/CleaningSummary.php`：清理規則說明頁的內容與筆數。
- 測試：`tests/Unit/NjsMortalityHistoricalDataCleanerTest.php`、`tests/Unit/NjsMortalityHistoricalImportTest.php`、`tests/Unit/NjsMortalityDataviewerTest.php`（含清理規則說明頁）。

## 待辦事項

- [x] 產生個案修正資料檔，並以原始檔試跑清理（不寫資料庫），全部個案可套用（2026-12-23）。
- [x] 分枝存活長度、主軸斷點離樹基距離改存至小數第二位，保留原始值（2026-12-29）。
- [x] 本機匯入 10 個原始檔，核對 cleaned 與 xlsx 整理結果、各類修改筆數（2026-12-29）。
- [x] 補上 Lan 7513-0 2024、2025 年觀察值，並重新匯入核對（2026-12-29）。
