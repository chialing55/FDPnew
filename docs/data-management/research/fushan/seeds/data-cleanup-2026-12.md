# 福山種子雨｜2026 年 12 月資料整理

> 文件維護日期：2026-12-08

本文件記錄本次資料整理的原因、決定、處理方式及盤點結果，不作為待辦清單。長期算法與操作規則留在各功能文件；尚未實作的項目集中於 [README 待辦事項](README.md#待辦事項)。

## 舊物種表與 fruiting_ht 搬移

### 整理原因與處理方式

種子雨設定統一使用 `fs_seeds.splist`，已鑑定物種的名稱與分類資訊由 `FushanSeedSpeciesService` 合併植物名錄服務取得。舊 `fs_base.seeds_spinfo` 的 fruiting_ht 透過 `2026_08_27_000002_move_fruiting_ht_to_fs_seeds_splist` 搬至 `fs_seeds.splist`，以 sp 對應。

2026-12-08 刪表與長距石斛補正前的本機盤點：

- 舊表 108 種；其中 102 種可對應目前 splist。
- 本機搬移 migration 已執行，中央 ledger 有紀錄。
- splist.fruiting_ht 非空 102 筆：A 92 筆、B 10 筆；逐筆與來源比對，差異 0 筆。
- 其他 66 筆 fruiting_ht 為 NULL，不因缺少來源而推定值。

### 未對應的 6 種

| 代碼 | 舊表中文名 |
| --- | --- |
| CINNAU | 牡丹葉桂皮 |
| CYCLSE | 毽子櫟 |
| ILEXFI | 臺灣糊樗 |
| LORANT | 桑寄生 |
| SAURTR | 水冬瓜 |
| SYMPWI | 月桂葉灰木 |

上述代碼在本機 splist 與 fulldata 均無資料；另以中文名及 SAUR 前綴查詢，也未找到水冬瓜。使用者已確認這 6 筆不需保留、不加入目前種子輸入名錄，僅將名單記錄於本整理文件。

### 頁面與程式依賴檢查

2026-12-08 搜尋 app、routes、resources、config、public/js、tests 及 database/migrations，並核對種子頁面的主要資料來源：

| 功能 | 現行主要資料來源／程式 |
| --- | --- |
| 相關文件、輸入流程、輸入注意事項 | 各頁面文件及既有內容來源，未引用舊表 |
| 輸入、正式資料修改、UNKNOWN 正式資料 | record1／fulldata、splist 與 FushanSeedSpeciesService |
| 基本驗證、送審、人工檢查、結案匯入 | FsSeedsCheck、SeedsReviewService、SeedsWorkflowController；名錄透過 FushanSeedSpeciesService |
| 單次 census 及歷年資料檢視 | fulldata、dateinfo |
| UNKNOWN 目錄與照片 | unknown、unkphoto 及正式資料；物種選項透過 FushanSeedSpeciesService |
| 物種名錄 | 公開 /splist 的植物名錄流程；未引用舊表 |
| 資料下載 | fulldata、dateinfo、SeedDownloadFieldCatalog |
| 研究成果 | fulldata、dateinfo、splist；植物組成的科屬資訊另讀 fs_base.spinfo |

本機可見的 fs_base／fs_seeds view、trigger、routine 定義中，引用 seeds_spinfo 的數量均為 0。

**結論：目前頁面與日常功能已不依賴 fs_base.seeds_spinfo。** 未使用的 `FsBaseSeedsSpinfo` Model 已移除；僅歷史搬移與本次刪表 migration 讀取來源表，均非頁面執行路徑。

`fs_base.spinfo` 與 `fs_base.seeds_spinfo` 是不同資料表，前者仍被研究統計使用，不在本次淘汰範圍。

### 舊表刪除

新增 `2026_12_08_000001_drop_unused_fs_base_seeds_spinfo`，排序在 fruiting_ht 搬移之後。執行前確認目標欄位存在，並逐筆比對能對應至 splist 的 fruiting_ht；資料不一致時拋出例外，不刪表。舊表已不存在時直接結束。

歷史搬移 migration 保留，以維持從舊資料庫升級的執行順序；新刪表 migration 不重跑搬移，也不新增已確認捨棄的 6 種。刪表不影響 fs_base.spinfo 或 fs_seeds.splist。

本次在本機手動備份所有資料庫至 `storage/app/private/backups/before-drop-seeds-spinfo-20261208.sql.gz`，備份不提交 Git，也不是 migration 自動產生的檔案。原表結構、108 筆來源資料與中央 migration ledger 均由該備份保存；`down()` 不自動重建，回復應取自備份，不能從 splist 反推完整舊表。

2026-12-08 本機執行結果：

- 全資料庫備份完成，包含 18 個資料庫；已驗證 gzip 完整性、dump 完成標記、舊表結構及中央 ledger 存在於備份。
- 備份 SHA-256：`3f5814c7df86e70405ca1a895ac66e0188770f9c1e62763d423d17e509c2b073`。
- 從預設連線執行 migration，Trap 042 清理、日期歸屬整理及舊表刪除三支均成功，中央 ledger 無 pending 或異常紀錄。
- fs_base.seeds_spinfo 已不存在；fs_base.spinfo 仍存在。
- splist.fruiting_ht 仍為非空 102 筆（A 92、B 10），物種服務可正常讀取 168 筆設定。
- 本機 remaining Trap 042 為 0 筆；日期整理 migration 已完成登錄。

## 補正 fruiting_ht

2026-12-08 依使用者指示，將長距石斛（DENDCH）的 fruiting_ht 由 NULL 改為 A，透過 `2026_12_08_000002_set_dendrobium_fruiting_height` 執行。本機已完成，逐欄比較僅此一值改變；splist 分布為 A 93、B 10、NULL 65。

同時指定的「樹絨蘭」未在本機 splist 或合併植物名錄後的種子名錄找到，物種代碼待使用者提供，不新增或猜測對應。排除 UNK／nothing 後，另有紅皮、槭葉括樓、硃砂根、小錦蘭、楊梅、三斗柯、白匏子、薹屬、鄧氏胡頹子、烏來石山桃等 10 種 fruiting_ht 為 NULL，本次未更動。

補正前另備份 splist 全部 168 筆至 `storage/app/private/backups/fs-seeds-splist-before-fruiting-height-20261208.json`；全資料庫備份位置仍為本文件「舊表刪除」記錄的 `.sql.gz`。

## 略過期次狀態統一

種子 dateinfo 的略過狀態統一為 `not_surveyed`。新增 `2026_12_08_000003_normalize_fs_seeds_skipped_status`，將舊 `skipped` 改為 `not_surveyed`，僅更新狀態、不更動日期與研究資料；已統一時重複執行不產生變更。研究成果調查次數／略過次數及 dateinfo 下載篩選只使用統一狀態。

2026-12-08 本機執行前盤點：skipped 為 0 筆，現有狀態為 imported 1,170 筆、pending_review 1 筆、in_progress 1 筆。舊審核流程 migration 曾進行同類轉換；此次另加獨立 migration，確保更新流程一致，不修改歷史 migration。本機已執行新 migration，中央 ledger 稽核正常；另以可回滾交易驗證 skipped 轉換與重複執行，未保留測試異動。

## Trap 042 清理

- 已確認 Trap 42 不使用，包含 nothing 也不保留。
- 輸入、結案補 nothing、正式資料刪除後補 nothing，統一透過 `SeedTrap::isSurveyTrap()` 排除 042。
- 2026-12-07 本機原有 102 筆 Trap 042，全部為 nothing；完整備份後刪除，剩餘 0 筆。
- `2026_12_07_000002_remove_unused_trap_042_from_fs_seeds_fulldata` 將清理納入 migration；已清空時不影響其他資料。
- 備份位置、migration 範圍與回復方式見 [Trap 042 正式資料清理](trap-042-cleanup.md)。

## 調查日期與歸屬整理

### 規則統一

舊流程曾先以一套算法寫入，再由另一套同步規則覆寫。本次統一由 `SeedsDateinfoSyncService` 計算：

1. 依兩次實際收集日期的間隔一半初步判定歸屬月，剛好一半歸本月。
2. 新月份首筆若前月初步恰有 3 次，優先歸前月；前月已有 4 次且剛好一半，歸本月。
3. 依最終年月產生歸屬年、month、date1、period，保留實際 date。

新增／修改日期改用單一服務計算及交易寫入；修改日期已補上有效日期、年份及前期 5–10 天間隔檢查。

### 歷史資料整理

- 先前本機 1,172 期試算，有 6 期需調整 month、date1：91、143、465、587、687、765；歸屬年與 period 不變，對應 962 筆正式資料的月份歸屬。
- 另以原舊程式比較時有 13 期差異，且包含跨年產生月份 00 的漏洞，因此未採原舊程式回填。
- 新增 `2026_12_07_000003_recalculate_fs_seeds_dateinfo_assignments`，固定保存本次算法，只更新有差異的衍生欄位，不修改實際 date 或 fulldata 內容。
- migration 測試時，本機上述 6 期已符合新算法；另於交易中重現原值驗證可正確整理，測試後回滾。
- 完整算法、範例、欄位定義與回復方式見 [調查日期與歸屬算法](survey-date-assignment.md)。

2026-12-16 的正式資料重複與 `nothing` 修復另見[資料修復紀錄](data-corrections.md)。

## 整理檔案與 migration 對照

| 整理項目 | 詳細文件 | migration |
| --- | --- | --- |
| fruiting_ht 舊表搬移 | 本文件「舊物種表與 fruiting_ht 搬移」 | 2026_08_27_000002_move_fruiting_ht_to_fs_seeds_splist |
| 刪除未使用物種表 | 本文件「舊表刪除」 | 2026_12_08_000001_drop_unused_fs_base_seeds_spinfo |
| 補正長距石斛 fruiting_ht | 本文件「補正 fruiting_ht」 | 2026_12_08_000002_set_dendrobium_fruiting_height |
| 統一略過期次狀態 | 本文件「略過期次狀態統一」 | 2026_12_08_000003_normalize_fs_seeds_skipped_status |
| 移除 Trap 042 | [Trap 042 清理](trap-042-cleanup.md) | 2026_12_07_000002_remove_unused_trap_042_from_fs_seeds_fulldata |
| 統一歷史日期歸屬 | [調查日期與歸屬算法](survey-date-assignment.md) | 2026_12_07_000003_recalculate_fs_seeds_dateinfo_assignments |

migration 隨既有部署流程套用，不另列正式環境自動執行提醒。此處盤點與資料庫依賴查詢僅針對本機及目前程式，不代表已登入正式主機驗證。
