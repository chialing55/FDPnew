# 福山種子雨資料說明

> 文件維護日期：2026-11-24

本文件說明福山種子雨資料的調查期次、工作資料、正式資料、物種名錄及 UNKNOWN 資料層級。完整資料表欄位字典尚待盤點，列於 README 待辦。

## 調查單位

- `census`：每次種子網收集與分類的調查期次。
- `trap`：種子網編號，正式格式為三碼；一般範圍為 001–107。目前輸入驗證排除 Trap 42，但結案補 `nothing` 仍包含 Trap 42，待規則確認後統一。
- 一筆分類資料由 census、trap、種類 `csp` 與類別 `code` 組成；同一組合不可重複。
- 實際收集日保存在 `dateinfo.date`；系統另推算歸屬用的 `date1`、year、month 與 period。

## 資料表與用途

| 資料表 | 用途 |
| --- | --- |
| `dateinfo` | census、收集日期、歸屬年月、period、調查人員、備註、流程狀態與掃描檔狀態。 |
| `record1` | 可同時保存多個尚未結案 census 的工作資料、檢查訊息與管理員修改標記。 |
| `fulldata` | 管理員審核結案後的正式種子雨分類資料。 |
| `review_items` | 自動或管理員建立的人工檢查、補件與確認紀錄。 |
| `census_files` | 當週調查紙本掃描檔、物種確認照與樣本標籤照。 |
| `splist` | 種子雨使用的物種名稱、代碼、鑑定狀態、種子大小及結果高度。 |
| `fixlog` | 正式資料新增、更新及刪除的簡要異動紀錄。 |
| `unknown` | UNKNOWN 名稱與描述。 |
| `unkphoto` | UNKNOWN 照片、拍攝資訊及說明。 |

資料庫的 `storage_path` 保存檔案相對路徑。物種確認照與樣本標籤照存放於 `FDPfiles/fushan/seeds/census/{census}`。調查紙本掃描檔集中存放於 `FDPfiles/fushan/seeds/survey-scans`，並以 `{census}.pdf` 命名，例如 `1178.pdf`。檔案的下載與預覽均由後台權限路由提供。

## 資料流

```text
建立 dateinfo census
        ↓
record1 每週分類輸入與檢查
        ↓
整期驗證、人工檢查照片與掃描檔
        ↓
送審並鎖定該 census，管理員審核與補件
        ↓
管理員結案：補齊 nothing、寫入 fulldata、刪除該 census 的 record1
        ↓
資料檢視／資料下載／研究成果
```

- 若某 Trap 在該 census 沒有分類資料，匯入正式資料時補一筆 `csp = nothing`、`sp = NOTHING` 的紀錄。
- 略過某次調查會將 `dateinfo.status` 設為 `not_surveyed`；已有工作資料或正式資料時不可略過。舊有 `skipped` 紀錄視為相同狀態。
- `fulldata.sp` 與 `identified` 由物種名錄補入；找不到名錄對應時，`sp` 為空白、`identified` 為 `N`。

## 類別 Code

| Code | 調查內容 |
| --- | --- |
| `1` | 成熟果實 |
| `2` | 種子 |
| `3` | 果實附屬物或指定碎片 |
| `4` | 其他果實碎片 |
| `5` | 未成熟果實 |
| `6` | 花；花苞不計 |

Code 決定 count、seeds、viability、fragments 與 sex 的可用值。詳細規則見[資料輸入](data-entry.md#類別與欄位驗證)。

## 物種與 UNKNOWN

- 已知種類從種子雨名錄選擇，正式資料保留中文調查名稱 `csp`、物種代碼 `sp` 與是否已鑑定 `identified`。
- 不確定種類在一般輸入時使用 `UNKUNK`，疑似名稱或判讀線索寫入 note。
- UNKNOWN 頁另管理未知名稱、描述及照片；管理員可進入指定 UNKNOWN 的正式資料列進行整理。
- `nothing` 只代表該 Trap 在該 census 沒有分類資料，不是 UNKNOWN 物種。
