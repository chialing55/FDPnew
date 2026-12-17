# 福山 GEO-TREES 資料字典

> 文件維護日期：2026-12-17

本文件列出福山 GEO-TREES 資料表的欄位、型態、鍵值、關聯、空值、預設值與用途。來源、代碼與核准狀態見[資料說明](data-spec.md)。

依本機 `fs_geo_tree_survey`（connection `fs_geo_tree_survey`）實際結構整理，2026-12-17 以 `SHOW CREATE TABLE`、索引及外鍵唯讀查核，並比對現有程式與文件；只記錄資料結構，不記錄筆數與值分布，正式環境須另行核對。「空值／預設」欄 NN 為 NOT NULL，N 為可為 NULL；未註明預設者無預設。標示「待確認」者為依據不足，或與規格、程式不符的項目，追蹤於 README 待辦，不作為資料修正依據。

## 資料表總覽

| 分類 | 資料表 | 引擎 | 單位／鍵 | 程式使用 |
| --- | --- | --- | --- | --- |
| 來源 | `census5_part` | MyISAM | 第五次每木背景資料；stemid 主鍵 | `FsGeoTreeSurvey\Census5Part` |
| 工作 | `record1` | InnoDB | 第一次輸入；stemid 主鍵 | `FsGeoTreeSurvey\Record1` |
| 工作 | `record2` | InnoDB | 第二次輸入；stemid 主鍵 | `FsGeoTreeSurvey\Record2` |
| 維運 | `migrations_legacy_wrong_connection_20261120` | InnoDB | 舊錯誤連線 migration ledger；id 主鍵 | 研究頁面未使用；維運歷史保留表 |

字元集：`migrations_legacy_wrong_connection_20261120` 為 utf8mb4，其餘為 utf8mb3。

## 關聯

本資料庫各表未建立資料庫外鍵。下列為程式或資料欄位的值對應，不代表資料庫強制約束。

```text
census5_part.stemid ──→ record1／record2.stemid                  來源與雙次輸入配對，無 FK
census5_part.tag／spcode ──→ fs_tree.base／fs_base.tree_splist  來源匯入時以值連接，無 FK
```

來源 SQL 仍使用舊 `fs_base.tree_splist`，尚未改為共用植物名錄；見[來源產製](census5-part.md)。

各表均無 `deleted_at`，現有研究 Model 亦未使用 `SoftDeletes`。

## `census5_part`／`record1`／`record2`

三表欄位、型態、預設與索引相同，差別為引擎及資料角色：來源表為 MyISAM，兩張工作表為 InnoDB。下表描述來源值與本次輸入值，不能把工作表視為已核准正式資料。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `stemid` | char(20) | NN | PK | 枝幹識別碼 |
| `tag` | char(10) | NN | 索引 | 植株牌號（文字，保留前置零與尾碼） |
| `branch` | int | NN | 索引 | 枝號；0 為主幹 |
| `dbh` | float | NN |  | 來源為第五次每木胸徑；工作表為本次 DBH（cm），初始化為 0 |
| `h1` | float | NN |  | 沿用每木高度欄位；GEO-TREES 未見輸入用途，定義／單位待確認 |
| `h2` | float | NN |  | 沿用每木高度欄位；工作表初始化為 0；定義／單位待確認 |
| `code` | char(20) | NN |  | 來源保留每木 Code；工作表初始化空字串，本次使用 C／I／P／R 合法組合 |
| `status` | char(20) | NN |  | 來源 -9 於建立工作表時改空白；現行輸入為空白、0、-1、-2、-3 |
| `pom` | float | NN |  | 胸徑量測位置（m）；工作表初始沿用來源 POM |
| `note` | char(255) | NN |  | 備註 |
| `date` | char(10) | NN |  | 字串而非 date 型態；工作表初始化為 0000-00-00，空白／零日期視為未輸入 |
| `confirm` | char(2) | NN |  | 縮水確認；勾選存 1，未勾選為空字串 |
| `tofix` | char(2) | NN |  | 沿用每木待修正欄位；工作表初始化空字串；來源代碼釋義待確認 |
| `alternote` | longtext | NN |  | longtext 儲存特殊修改 JSON 文字，空字串代表無內容；非資料庫 JSON 型態 |
| `updated_at` | varchar(255) | NN | 索引 | 更新時間字串；不是 timestamp；初始化空字串 |
| `updated_id` | char(20) | NN | 索引 | 最後更新者帳號 |
| `spcode` | char(6) | NN | 索引 | 來源物種代碼，來源匯入依舊名錄對應中文名 |
| `csp` | char(50) | NN |  | 調查使用的中文物種名稱 |
| `qx` | char(2) | NN | 索引 | 20×20 樣方 X 編號，以文字保存 |
| `qy` | char(2) | N，預設 NULL | 索引 | 20×20 樣方 Y 編號，以文字保存，可空 |
| `sqx` | int | NN | 索引 | 5×5 子樣區 X 編號 |
| `sqy` | int | N，預設 NULL | 索引 | 5×5 子樣區 Y 編號，可空 |
| `show` | int | NN，預設 `1` |  | 是否列入輸入顯示；1 為顯示 |

## 停用、備份及未使用資料表

- `migrations_legacy_wrong_connection_20261120`：欄位為 `id` int unsigned（NN、自動遞增、PK）、`migration` varchar(255)（NN）、`batch` int（NN），無 FK。保留舊錯誤連線的 migration 紀錄，不作研究資料或現行 migration ledger；現行規範見[研究資料庫維運](../../../operations/research-databases.md)。

## 查核事項與待確認

- 來源表 status 的 -9 在建立工作表時改為空字串，來源本身不變。
- `2026_09_03_000001_create_geo_tree_survey_record_tables.php` 複製來源，再重設 dbh、h2、date、code、confirm、tofix、alternote、updated_at、updated_id、show；h1、pom 與其他背景仍沿用。不可將資料表的預設值誤當成初始化流程的實際寫入值。
- NN 不表示已輸入：工作表初始化為零日期、DBH=0、Code 空白，這些值可能只是尚未輸入。
- Status、Code 與比對排除規則見[資料說明](data-spec.md)及[驗證規則](data-entry-validation.md)。
- h1／h2／tofix 的舊欄位釋義待確認，追蹤於 [README 待辦](README.md#待辦事項)。
