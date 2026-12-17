# 福山小苗資料說明

> 文件維護日期：2026-12-16

本文件說明福山小苗長期使用的資料模型、雙次輸入工作表及欄位代碼。各資料表欄位見[資料字典](data-dictionary.md)，操作方式見[資料輸入](data-entry.md)，紀錄紙見[相關文件](related-documents.md)，管理員匯入流程見[資料處理](data-processing.md)。

## 一、調查範圍

- 調查原則為每年 2 月與 8 月各一次，系統以 census 識別調查次序。
- 調查單位為 Trap；每個 Trap 內包含 Plot、小苗個體及其主幹或萌蘗枝幹。
- 同一個體以 `mtag` 識別，各枝幹以 `tag` 識別；一個 `mtag` 可以對應多個 `tag`。
- 系統同時保存樣區環境、小苗調查、新增小苗、撿到環與特殊修改資料。

## 二、正式資料層級

### `seedling_individuals`

保存個體層級資料，包括 `mtag`、Trap、Plot、物種 `csp`、位置 `x／y`、合併目標 `merge_to`（nullable unsigned int，指向目標個體 id）及軟刪除狀態。

X／Y 的 `-1` 表示座標缺資料，與有效座標 `0` 不同；匯入檢查接受 `-1` 或 0～100，並保留原值。

### `seedling_stems`

保存枝幹層級資料，包括 `mtag`、`tag`、分支號 `branch`、該編號小苗數量 `ind`、是否萌蘗 `sprout`、改號目標 `merge_to`（nullable unsigned int，指向目標 Stem id）及軟刪除狀態。一個個體可以有主幹及多個萌蘗枝幹。

### `seedling_records`

保存每次調查的枝幹紀錄，包括 census、年、月、日期、tag、苗高 `ht`、子葉數 `cotno`、真葉數 `leafno`、Status、招募類型 `recruit`、note、更新者及軟刪除狀態。

### `seedling_cov`

保存 census、年、月、Trap／Plot 的調查日期、地表覆蓋度 `cov`、覆蓋高度 `ht`、冠層光度 `canopy` 與 note；不含更新者欄位。`ht` 為歷史調查資料，現已不調查，保留欄位與既有資料，新匯入固定寫 0。

census 為必要的調查期次，與 seedling_records 使用同一期次；保留既有年月及日期欄位。歷史資料依 seedling_records 的 year／month 唯一對應回填，無法唯一對應時 migration 停止。第 58 次調查年份更正與覆蓋度歷史 census 回填的條件、migration 及驗證見[資料修復紀錄](data-corrections.md)。

### `seedling_roll`

保存每次調查撿到的環：census、年、月、日期、Trap、Plot、tag、note、更新者及時間。同一期次可重複記錄同一 tag（例如同日在不同 Plot 撿到），不設 census＋tag 唯一鍵；tag 不一定對應現有枝幹，不設外鍵。匯入大表時由 `slroll1` 寫入並帶入本次 census。census 46～60 的歷史資料由原各期 `slroll_YYYYMM` 合併，見[資料修復紀錄](data-corrections.md#2026-12-16撿到環歷史表合併為-seedling_roll)。

### `seedling`

匯入大表流程重建整張表；資料修改頁的新增、修改、改號及刪除即時重建受影響植株的列。

供既有資料檢視與分析使用的整併表，由 individuals、stems 與 records 重建。正式身分及調查資料仍以三張正規化資料表為準。

## 三、雙次輸入工作表

| 資料內容 | 第一次輸入 | 第二次輸入 | 正式資料 |
| --- | --- | --- | --- |
| 小苗調查 | `record1` | `record2` | individuals、stems、records |
| 樣區環境 | `slcov1` | `slcov2` | `seedling_cov` |
| 撿到環 | `slroll1` | `slroll2` | `seedling_roll` |

`record1／record2` 由最新一期正式資料依紀錄紙共用篩選規則初始化，不另建 slrecord 中介表。工作表不是正式資料；未完成兩次輸入、比對與管理員匯入前，不會出現在正式資料檢視及下載結果。

兩工作表皆有隱藏、唯讀的 nullable `source_id`，指向來源 `seedling_records.id`。初始名單及補入的歷史主幹保存來源，本次真正新增的苗為 NULL；以此區分原名單與新增資料，不再用流水號上限。source_id 不顯示於輸入及修改表格，不參與雙次比對，也不接受用戶端寫入。判斷 Recruit 是否由 O 自動轉 S 時，透過此 id 回查來源；不另存 original_recruit。前次 R 在本次初始化成 O，回復時亦視為本次 O 基準。

`2026_12_11_000001_rename_fs_seedling_entry_tables` 將 slrecord1／2 改名並保留既有資料，新增 source_id；只有能唯一對應本次以前最後一期正式紀錄時回填。不變更舊歷史備份表名。record1 保留 alternote_completed／deleted_at，record2 沒有這兩欄。舊 slrecord 不再被程式讀寫，但 migration 不擅自刪除既有舊表或內容。

## 四、調查欄位與代碼

### Status

| 代碼 | 意義 |
| --- | --- |
| A | 存活 |
| G | 見環不見苗 |
| D | 死亡 |
| N | 消失 |

### 招募類型

| 代碼 | 意義 |
| --- | --- |
| R | 本次新增苗 |
| O | 舊苗；過去漏記而補入的舊苗，note 須說明「漏作」 |
| T | DBH ≥ 1 cm，因萌蘗而納入調查的樹苗 |
| S | 原本為小苗，後來長大至 DBH > 1 cm，長度、子葉數及真葉數記 -2；存活狀態另外填寫 |
| N | 先前已消失的工作名單標記 |

Status 的研究代碼為 A／G／D／N；T／S 屬於 Recruit。新增苗 Recruit 選項維持 R／O／T，舊苗長大使用 Recruit=S，存活時 Status=A。2026-12-11 本機正式資料查核：recruit=S 有 185 筆、status=S 無資料。輸入時原 O 的主幹／分支三個量測皆 -2 會自動轉 S，誤填還原與備註提醒見資料輸入文件。

### 量測特殊值

| 數值 | 意義 |
| --- | --- |
| `999` | 苗高超過 200 cm |
| `99` | 真葉數超過 50 |
| `-1` | 未量測 |
| `-2` | DBH ≥ 1 cm |
| `-4` | 見環不見苗或死亡 |
| `-6` | 消失 |
| `-7` | 主幹或分枝死亡，但個體仍存活 |

特殊值的欄位組合仍須通過輸入頁的前後端驗證，不能只依單一欄位判讀。

## 五、萌蘗與枝幹

- `sprout = False` 表示種子苗或主幹；`sprout = True` 表示萌蘗枝幹。4207、4213、A984、E850 為枯枝萌蘗，主幹的 sprout 為 True。
- 枝號採「主幹.分枝」概念管理，同一個體各枝幹使用不同 tag，分支號記於 `branch`（主幹為 0）。
- 個體層級的 Trap、Plot、物種與位置由 `mtag` 對應；枝幹層級資料由 tag 對應。
- 個體仍存活但某枝幹死亡時可使用 `-7`，不能把整株狀態誤改為死亡。
- 已死個體若出現新萌蘗且正式資料中沒有可用主幹，須交由資料管理員處理。

## 六、資料完整性

- `mtag`、`tag` 與 census 的關係須能唯一對應資料層級。
- 同一個體各枝幹的個體狀態須一致；枝幹特殊值可依萌蘗狀況不同。
- 個體、枝幹與調查紀錄的軟刪除狀態須一起判讀。
- 正式資料匯入前，兩次輸入的環境、小苗、撿到環及新增苗須完成比對。
- 匯入後須重建或核對 `seedling` 整併表，再由資料檢視及下載確認 census 與筆數。

## 七、相關文件

- [相關文件](related-documents.md)：紀錄紙、種子網分布圖及輸入資料檢查流程。
- [資料字典](data-dictionary.md)：各資料表欄位、型態、鍵值與關聯。
- [資料輸入](data-entry.md)：第一次、第二次輸入及比對。
- [資料處理](data-processing.md)：資料修改、資料匯入大表與工作表整理。
- [資料檢視](data-viewer.md)：正式整併資料的查詢與篩選。
- [資料下載](data-download.md)：census 範圍及輸出欄位。
- [程式維護對照](technical-maintenance.md)：程式、資料表與維護責任。

## 操作中資料表的儲存引擎

`record1／record2`、`slcov1／slcov2`、`slroll1／slroll2`、`seedling_individuals`、`seedling_stems`、`seedling_records`、`seedling_cov`、`seedling_roll` 及現行 `seedling` 統一使用 InnoDB。migration `2026_12_14_000003_use_innodb_for_fs_seedling_active_tables` 只轉換明列且已存在的表，不改欄位、資料或歷史備份；已是 InnoDB 者略過。新建 record1／2 明確指定 InnoDB，seedling 重建保留既有 InnoDB 表，只更換資料。

歷史備份與已停用的 slrecord 中介表維持原引擎，不強制轉為 MyISAM；新備份使用 CREATE TABLE LIKE 時沿用來源的 InnoDB。引擎轉換屬 DDL，執行前先備份，逐表轉換失敗時核對已完成範圍後重試，不可自動轉回 MyISAM。
