# 福山種子雨匯入正式大表

> 文件維護日期：2026-12-08

本文件依現行程式說明管理員結案時，如何將工作表 `record1` 匯入正式表 `fs_seeds.fulldata`。Laravel 連線名稱為 `mysql2`。

## 入口與執行順序

- 管理員由「資料審核」完成結案，呼叫 `SeedsWorkflowController::close()`；不是另設一個直接匯入大表的入口。
- 整期基本驗證由 `SeedsReviewService::validateCensus()` 執行，逐列呼叫 `FsSeedsCheck`，並更新工作表的 `checknote`。

## 結案前檢查

1. 後端確認操作人員具有管理員身分。
2. 在 `mysql2` 交易內以 `lockForUpdate()` 鎖定該 census 的 `dateinfo`。
3. 期次狀態須為 `pending_review`，否則拒絕。
4. 該 census 不得已有任何 `fulldata`；已有即拒絕，不合併、不覆寫。
5. 未標記刪除的工作資料至少一筆，且整期基本驗證通過，包括 Trap、種類、Code、數量及重複鍵等既有規則。
6. 該 census 不得有狀態非 `confirmed` 的審核事項。
7. 必須已有調查掃描檔紀錄；若工作資料有 `admin_modified = true`，`scan_status` 必須為 `confirmed`。

第 7 項實際檢查的是附件資料列，不是在結案時重新讀取磁碟確認 PDF 是否存在。照片要求在審核事項確認時檢查，結案檢查其確認狀態。

## 欄位轉換

僅匯入 `record1.admin_deleted = false` 的資料。

| 正式欄位 | 來源與處理 |
| --- | --- |
| row_uuid | 保留工作資料的識別碼，供結案後對照審查事件。 |
| census、trap、csp、code | 沿用工作資料；Trap 在輸入／審核儲存流程正規化為三碼，結案驗證排除 042。 |
| count、seeds、viability、fragments、sex、identifier、note、checknote | 沿用工作資料；結案前基本驗證更新 checknote。結案不另以驗證回傳的正規化內容覆寫其他工作欄位。 |
| sp、identified | 依 `FushanSeedSpeciesService::keyedByCsp()` 的當下名錄重新取得；未對應時 sp 為空字串、identified 為 N。 |
| updated_id、updated_at | 本次結案管理員帳號及結案時間。 |
| id | 不沿用工作表 id，由正式資料表產生。 |

`admin_modified`、`admin_deleted` 等審核控制欄位不複製至正式大表。結案使用批次 insert，沒有逐列寫入正式資料修改用的 `fixlog`；審查事件與附件保留於原流程資料表。

## 補 nothing

1. 從本次未標記刪除的工作資料，整理已出現的 Trap。
2. 遍歷 001–107，透過 `SeedTrap::isSurveyTrap()` 排除 042，共 106 個有效收集網。
3. 僅為未出現的有效 Trap 補一筆 `nothing`；已有任一筆資料的 Trap 不補。

補入欄位固定如下：

- census 為本次期次，trap 為三碼網號。
- csp = `nothing`、sp = `NOTHING`、identified = `Y`、code = `0`。
- count、seeds、viability、fragments 均為字串 `0`。
- row_uuid 為 NULL；sex、note、checknote 為空字串。
- identifier 使用 `SeedRecordDefaults::NOTHING_IDENTIFIER`，目前為「張楊家豪」。
- updated_id、updated_at 記錄結案人員與時間。

工作資料中標記刪除的列不算已出現的 Trap，因此某網資料若全部標記刪除，會補 nothing；042 永不補入。既有 042 資料另由[清理 migration](data-corrections.md#trap-042)刪除。

## 交易與防重複匯入

同一個 `mysql2` 交易內依序執行：鎖定期次、驗證、組合正式資料與 nothing、批次新增 `fulldata`、將 `dateinfo.status` 改為 `imported`、刪除該 census 全部 `record1`（包含標記刪除列）。其他期次不清除。

- 同期結案透過 dateinfo 列鎖序列化；重送時因狀態已為 imported 或已有正式資料而拒絕。
- 發生例外時由交易回滾，前提是相關資料表支援交易。程式未在結案時檢查各表 engine。
- 結案不刪除審查事件、照片、掃描檔或 dateinfo，也不刪除其他 census 的工作資料。
- 匯入後可從單次 census 資料檢視或下載查閱。

## 程式對照

- 結案匯入：`app/Http/Controllers/Fushan/SeedsWorkflowController.php::close()`。
- 工作資料驗證：`app/Services/Fushan/SeedsReviewService.php::validateCensus()`、`app/Jobs/FsSeedsCheck.php`。
