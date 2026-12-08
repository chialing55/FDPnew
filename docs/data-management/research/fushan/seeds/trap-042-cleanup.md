# Trap 042 正式資料清理

> 文件維護日期：2026-12-08

本次整體整理過程見 [2026 年 12 月資料整理](data-cleanup-2026-12.md)。本文件保留此項目的技術細節。

已確認 Trap 42 不使用。輸入、結案補 `nothing`、正式資料刪除後補 `nothing` 均排除此網；既有 `fulldata` 的 Trap 042 全部清除，不限 `csp`。

## 本機執行結果

2026-12-07 盤點為 102 筆，全部為 `nothing`。刪除前將完整資料列備份至 Laravel `storage/app/private/backups/fs-seeds-fulldata-trap-042-*.json`，驗證備份筆數後，在 InnoDB 交易內刪除；刪除 102 筆，剩餘 0 筆，總筆數減少量亦為 102。備份不提交 Git。

## 清理 migration

`2026_12_07_000002_remove_unused_trap_042_from_fs_seeds_fulldata` 透過 Laravel 連線 `mysql2`，刪除實際資料表 `fs_seeds.fulldata` 中所有 `trap = '042'` 的資料，不限種類，不變更資料表結構；已清空時不影響其他資料。

2026-12-08 已於本機執行並登錄中央 ledger，確認剩餘 0 筆。migration 隨既有部署流程套用，不另需手動刪除；備份與執行紀錄集中於[12 月資料整理](data-cleanup-2026-12.md#trap-042-清理)。

## 清理後核對

```sql
SELECT COUNT(*) AS remaining_count
FROM fs_seeds.fulldata
WHERE trap = '042';
```

結果應為 0。資料檢視與下載不再包含 Trap 042；研究成果重新套用範圍後使用清理後的資料。

## 回復

此資料刪除不可由 `migrate:rollback` 自動還原，`down()` 不重建資料。回復須由部署前備份取回刪除列，再確認主鍵及 `row_uuid` 沒有衝突後回填，避免覆寫之後的新資料；不可直接以舊備份覆蓋整張正式資料表。本機 JSON 保存完整原始欄位，可供逐列回復。
