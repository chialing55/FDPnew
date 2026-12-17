# 福山哈盆溪每木資料字典

> 文件維護日期：2026-12-17

本文件列出福山哈盆溪每木資料表的欄位、型態、鍵值、關聯、空值、預設值與用途。來源分層與轉換見[資料上傳](data-upload.md)，本次工作表與代碼見[資料輸入](data-entry.md)。

依本機 `hapen_tree`（connection `hapen_tree`）實際結構整理，2026-12-17 以 `SHOW CREATE TABLE`、索引及外鍵唯讀查核，並比對現有程式與文件；只記錄資料結構，不記錄筆數與值分布，正式環境須另行核對。「空值／預設」欄 NN 為 NOT NULL，N 為可為 NULL；未註明預設者無預設。標示「待確認」者為依據不足，或與規格、程式不符的項目，追蹤於 README 待辦，不作為資料修正依據。

## 資料表總覽

| 分類 | 資料表 | 引擎 | 單位／鍵 | 程式使用 |
| --- | --- | --- | --- | --- |
| 來源 | `fs2ha_base` | InnoDB | 植株背景；tag 為非唯一索引 | `TreeCsvImporter`、紀錄紙、檢視、工作表初始化 |
| 設定 | `fs2ha_splist` | InnoDB | spcode 非唯一索引 | 同上及新增植株物種對應 |
| 來源 | `fs2ha_survey1999` | InnoDB | 1999 枝幹調查；stemid 非唯一索引 | `TreeCsvImporter`、紀錄紙、檢視、工作表初始化 |
| 原始 | `fs2ha_base_raw` | InnoDB | base CSV 邏輯列；id 主鍵 | `TreeCsvImporter` 原值保存 |
| 原始 | `fs2ha_survey1999_raw` | InnoDB | survey1999 CSV 邏輯列；id 主鍵 | `TreeCsvImporter` 原值保存 |
| 工作 | `record1` | InnoDB | 第一次輸入；source_id 與 stemid 各唯一 | `TreeEntryPreparationService`、`TreeEntryService`、`TreeRecruitService` |
| 工作 | `record2` | InnoDB | 第二次輸入；source_id 與 stemid 各唯一 | 同上；`TreeCompare` 雙次比對 |

字元集：全部為 utf8mb4。

## 關聯

本資料庫各表未建立資料庫外鍵。下列為程式或資料欄位的值對應，不代表資料庫強制約束。

```text
fs2ha_base.tag ──→ fs2ha_survey1999.tag           歷史背景與枝幹配對，無 FK
fs2ha_base.spcode ──→ fs2ha_splist.spcode         歷史物種對應，無 FK
record1／record2.source_id ──→ fs2ha_survey1999.id  初始化來源，無 FK
record1.stemid ──→ record2.stemid                 雙次比對，無 FK
```

歷史主要表未強制 tag／stemid／spcode 唯一，原始重複與缺牌號須由來源驗證處理；工作表 source_id 可為 NULL，新增植株允許多列無歷史來源。工作表是初始化快照，不隨來源重新上傳而更新；尚無核准後正式調查表。

各表均無 `deleted_at`；目前以 Query Builder 讀寫，未使用 Eloquent 軟刪除。

## `fs2ha_base`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `tag` | varchar(100) | N，預設 NULL | 索引 | 歷史牌號，可空；主要表套用已確認缺牌號及重號修正，保留文字形式 |
| `spcode` | varchar(20) | N，預設 NULL | 索引 | 歷史物種代碼；匯入整理後缺值補 UNKUNK，不自動建立共用名錄連結 |
| `qx` | smallint unsigned | NN |  | 10×10 樣方 X 編號；輸入範圍 0–9 |
| `qy` | smallint unsigned | NN |  | 10×10 樣方 Y 編號；輸入範圍 0–19 |
| `subquad` | varchar(10) | N，預設 NULL |  | 來源小區字母 A／B／C／D；空白與 NA 在主要表轉 NULL |
| `quadx` | double | N，預設 NULL |  | 來源樣方內 X 座標；單位與原點待確認 |
| `quady` | double | N，預設 NULL |  | 來源樣方內 Y 座標；單位與原點待確認 |
| `plotx` | double | N，預設 NULL |  | 來源全區 X 座標；單位與原點待確認 |
| `ploty` | double | N，預設 NULL |  | 來源全區 Y 座標；單位與原點待確認 |
| `subqx` | tinyint unsigned | N，預設 NULL |  | 衍生小區 X：A／B=2、C／D=1；缺值 NULL |
| `subqy` | tinyint unsigned | N，預設 NULL |  | 衍生小區 Y：A／D=2、B／C=1；缺值 NULL |

## `fs2ha_splist`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `spcode` | varchar(20) | NN | 索引 | 物種代碼 |
| `common_name_c` | varchar(255) | N，預設 NULL |  | 歷史中文種名；unknown 由下游依 UNKUNK 顯示 |
| `taxon_id` | varchar(255) | N，預設 NULL |  | 來源分類群識別碼；所屬名錄系統與版本待確認 |
| `name_id` | varchar(255) | N，預設 NULL |  | 來源名稱識別碼；所屬名錄系統與版本待確認 |
| `simple_name` | varchar(255) | N，預設 NULL |  | 來源學名欄位 |
| `family` | varchar(255) | N，預設 NULL |  | 來源科名 |
| `genus` | varchar(255) | N，預設 NULL |  | 來源屬名 |
| `epithet` | varchar(255) | N，預設 NULL |  | 來源種小名 |
| `subsp_var` | varchar(255) | N，預設 NULL |  | 來源種下分類名稱／階層文字 |
| `family_c` | varchar(255) | N，預設 NULL |  | 來源中文科名 |
| `genus_c` | varchar(255) | N，預設 NULL |  | 來源中文屬名 |

## `fs2ha_survey1999`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `tag` | varchar(100) | N，預設 NULL | 索引 | 植株牌號（文字，保留前置零與尾碼） |
| `stemid` | varchar(120) | NN | 索引 | 枝幹識別碼 |
| `branch` | smallint unsigned | NN |  | 枝號；0 為主幹 |
| `dbh` | double | NN |  | 1999 年胸徑；來源必要數值，工作表帶入 dbh99（cm） |
| `H` | smallint unsigned | N，預設 NULL |  | 歷史高度欄位；單位及是否分級待確認；本次不使用 |
| `note` | text | N，預設 NULL |  | 歷史備註；保留來源並套用已確認追加規則 |

## `fs2ha_base_raw`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `tag` | text | N，預設 NULL |  | 來源 CSV 的 `tag` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `spcode` | text | N，預設 NULL |  | 來源 CSV 的 `spcode` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `qx` | text | N，預設 NULL |  | 來源 CSV 的 `qx` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `qy` | text | N，預設 NULL |  | 來源 CSV 的 `qy` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `subquad` | text | N，預設 NULL |  | 來源 CSV 的 `subquad` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `quadx` | text | N，預設 NULL |  | 來源 CSV 的 `quadx` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `quady` | text | N，預設 NULL |  | 來源 CSV 的 `quady` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `plotx` | text | N，預設 NULL |  | 來源 CSV 的 `plotx` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `ploty` | text | N，預設 NULL |  | 來源 CSV 的 `ploty` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `source_file` | varchar(255) | NN |  | 原始 CSV 檔名；不保存完整來源路徑 |
| `source_row` | int unsigned | NN |  | CSV 邏輯紀錄列號，表頭為第 1 列 |

## `fs2ha_survey1999_raw`

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `tag` | text | N，預設 NULL |  | 來源 CSV 的 `tag` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `stemid` | text | N，預設 NULL |  | 來源 CSV 的 `stemid` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `branch` | text | N，預設 NULL |  | 來源 CSV 的 `branch` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `dbh` | text | N，預設 NULL |  | 來源 CSV 的 `dbh` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `H` | text | N，預設 NULL |  | 來源 CSV 的 `H` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `note` | text | N，預設 NULL |  | 來源 CSV 的 `note` 原值，以文字保存；不正規化 NA、空字串或前後空白 |
| `source_file` | varchar(255) | NN |  | 原始 CSV 檔名；不保存完整來源路徑 |
| `source_row` | int unsigned | NN |  | CSV 邏輯紀錄列號，表頭為第 1 列 |

## `record1`／`record2`

兩表欄位、型態、預設及索引組合相同，各自獨立儲存；以下以 record1 列出。

| 欄位 | 型態 | 空值／預設 | 鍵 | 說明 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NN，自動遞增 | PK | 資料列識別碼 |
| `source_id` | bigint unsigned | N，預設 NULL | UNIQUE | 來源 fs2ha_survey1999.id；唯一但無 FK。新植株為 NULL |
| `stemid` | varchar(120) | NN | UNIQUE | 枝幹識別碼 |
| `tag` | varchar(100) | NN | 索引 | 植株牌號（文字，保留前置零與尾碼） |
| `branch` | smallint unsigned | NN |  | 枝號；0 為主幹 |
| `qx` | smallint unsigned | NN | 索引（qx＋qy＋sqx＋sqy） | 10×10 樣方 X 編號，0–9 |
| `qy` | smallint unsigned | NN | 索引（qx＋qy＋sqx＋sqy） | 10×10 樣方 Y 編號，0–19 |
| `sqx` | tinyint unsigned | NN | 索引（qx＋qy＋sqx＋sqy） | 5×5 小區 X，1／2；初始化取 base.subqx |
| `sqy` | tinyint unsigned | NN | 索引（qx＋qy＋sqx＋sqy） | 5×5 小區 Y，1／2；初始化取 base.subqy |
| `spcode` | varchar(20) | N，預設 NULL |  | 初始化取 base；新增僅唯一物種對應才填碼，未列／多碼為 NULL，明選 unknown 才為 UNKUNK |
| `csp` | varchar(255) | NN |  | 歷史中文名或新增時填寫名稱；未列名錄名稱可保留 |
| `dbh99` | double | N，預設 NULL |  | 歷史胸徑快照（cm）；新植株為 NULL |
| `previous_pom` | double | N，預設 NULL |  | 前次 POM 比較基準（m）；初始化明寫 1.3，新植株 NULL；欄位本身無 1.3 預設 |
| `date` | date | N，預設 NULL |  | 本次調查日期；初始化 NULL |
| `status` | varchar(10) | NN，預設 空字串 |  | 一般空白為存活，0／-1／-2／-3 為現行狀態，-9 為後端設定的新植株標記；主分枝例外見資料輸入 |
| `code` | varchar(20) | NN，預設 空字串 |  | C／I／P／R 合法組合；新增不能 C；R 限分枝 |
| `dbh` | double | N，預設 NULL |  | 本次胸徑（cm）；初始化 NULL，新增須 ≥1 |
| `pom` | double | NN，預設 `1.3` |  | 本次胸徑量測位置（m），預設 1.3 |
| `note` | text | N，預設 NULL |  | 本次備註；既有植株初始化沿用歷史 note |
| `confirm` | varchar(1) | NN，預設 空字串 |  | 縮水確認；勾選存 1，未勾選為空字串 |
| `alternote` | json | N，預設 NULL |  | 特殊修改 JSON，只保存背景更正內容；新植株不提供特殊修改 |
| `show` | tinyint(1) | NN，預設 `1` |  | 是否列入輸入顯示；1 為顯示 |
| `version` | int unsigned | NN，預設 `0` |  | 樂觀鎖版本；初始 0，儲存與刪除須核對 |
| `created_by` | varchar(100) | N，預設 NULL |  | 建立者帳號 |
| `updated_id` | varchar(100) | N，預設 NULL |  | 最後更新者帳號 |
| `created_at` | timestamp | N，預設 NULL |  | 建立時間 |
| `updated_at` | timestamp | N，預設 NULL |  | 更新時間 |

## 查核事項與待確認

- 沒有停用或備份表；raw 為原始資料層，不當作主要表的可覆寫備份。
- raw 保留來源 NA、空字串及空白；主要表將空字串／NA 轉 NULL，再套用已確認修正與 UNKUNK 補值。`NA.0`、`10963(10964)` 等完整識別字串不轉為數字或缺值。轉換、人工更正與重傳限制以[資料上傳](data-upload.md)為準，不在此重複列修正清單。
- 工作表無 census 欄位；本次輸入與 1999 快照以 dbh／dbh99 區分，不能推論為通用跨期正式資料模型。初始化與新增規則見[技術維護](technical-maintenance.md)。
- 工作表初始化後 date／dbh 為 NULL，status／code／confirm 為空字串，表示尚未輸入，不代表死亡或 DBH=0。
- H 單位與分級、歷史座標單位／原點、名錄 taxon_id／name_id 來源待確認，追蹤於 [README 待辦](README.md#待辦事項建立資料頁面時處理)。
