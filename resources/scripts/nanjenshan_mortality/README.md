# 南仁山樹木健康資料整理程式

2026-12 為清理歷年資料、製作 2027 年記錄紙所寫的整理程式，用於欖仁溪（Lan）與南仁山樣區 I（NanI）2022–2026 年資料。清理規則見 `docs/data-management/research/nanjenshan/mortality/field-definitions.md`。

Python 程式只用標準函式庫，不需安裝套件。

## 輸入

原始資料不放在專案中，存於使用者本機資料夾（不納入版控），執行時以參數指定：

- CSV 目錄（`Compile_CCK/`）：`Lan_2022.csv`～`Lan_2026.csv`、`NanI_2022.csv`～`NanI_2026.csv`
- xlsx 目錄（`完整檔 2022-2025/`）：`LAN*.xlsx`、`NAN1*.xlsx`（2022–2025 已整理的四年合併檔）

## 執行順序

```bash
python3 build_base.py <CSV 目錄> <xlsx 目錄> <工作目錄>  # 2022–2025 取 xlsx，2026 取原始 CSV，各年套用已確認個案修正
python3 count_issues.py <工作目錄> <counts.json>       # 各類問題筆數
python3 recheck_list.py <工作目錄> <回查清單.xlsx>      # 2026 年需逐筆回查清單，附前一年資料
node make_cleaning_doc.js <counts.json> <說明.docx>    # 資料清理分類說明 Word 檔
python3 case_list.py <CSV 目錄> <xlsx 目錄> <清單.xlsx> [<清單.json>]  # 2022–2025 個案修正清單（原始 CSV 套規則後與 xlsx 的差異）
python3 export_cases.py <CSV 目錄> <xlsx 目錄> database/data/njs_mortality_case_corrections.json  # 系統匯入用個案修正資料檔
```

`make_cleaning_doc.js` 需要 npm 套件 `docx`，專案未安裝。可在專案外的目錄 `npm install docx`，再以 `NODE_PATH=<該目錄>/node_modules` 執行。

## 檔案

| 檔案 | 用途 |
| --- | --- |
| `common.py` | 欄名對照、讀取 CSV／xlsx、輸出 xlsx |
| `build_base.py` | 建立清理基礎資料；已確認的個案修正寫在 `CONFIRMED`（含年度），未全部套用時中止 |
| `count_issues.py` | 依 A 類（可依規則清理）、B 類（需逐筆回查）統計筆數 |
| `recheck_list.py` | 產生 2026 年需逐筆回查清單 |
| `make_cleaning_doc.js` | 產生資料清理分類說明 |
| `export_cases.py` | 產生系統匯入用的個案修正資料檔（已確認個案＋「個案修正」工作表），見資料上傳文件 |
| `case_list.py` | 原始 CSV 套用清理規則後與 xlsx 比對，產生 2022–2025 個案修正清單；「參考」工作表列 xlsx 未依規則處理的差異 |

程式只讀取與產生檔案，不修改原始資料，也不連線資料庫。`export_cases.py` 的輸出供系統上傳時套用；其餘輸出只供分析與核對。
