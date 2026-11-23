# 福山小苗資料處理

> 文件維護日期：2026-11-20

> 權限：管理員

本文件說明會影響小苗調查資料的管理員功能：資料修改、資料匯入大表，以及匯入完成後的備份與工作表清理。操作前須確認 census、資料範圍與備份狀態。

## 資料修改

資料修改提供兩種入口：

- **特殊修改**：依 `slrecord1.alternote` 列出輸入期間標記的背景資料更正。
- **個別 tag 修改**：直接查詢指定 tag，顯示工作資料及正式資料。

頁面分三層顯示：

1. `slrecord1` 工作表。
2. `seedling_individuals／seedling_stems` 個體與枝幹資料。
3. `seedling_records` 歷次調查資料。

Trap、Plot、x、y、csp 屬於 individuals；mtag、tag、ind、sprout 屬於 stems；census、日期、量測、Status、Recruit 與 Note 屬於 records。修改 tag 或 mtag 前必須確認沒有重號及錯誤關聯。

刪除分為全部資料與單筆資料，實際使用軟刪除或工作表刪除依資料層級決定。特殊修改中若需刪除同一筆工作與正式紀錄，應先確認 records、stems、individuals 的依賴關係，不可只刪畫面其中一列。

## 資料匯入大表

### 匯入前提

- 第一次、第二次輸入均已完成。
- 資料比對沒有未處理差異。
- `slrecord1` 只包含單一 census，且等於 `seedling_records` 最新 census + 1。
- `slrecord1` 沒有空白或 `0000-00-00` 調查日期。
- 特殊修改已處理，工作表資料已重新核對。

### 匯入內容

- 將新個體與背景資料寫入 `seedling_individuals`。
- 將主幹及萌蘗枝幹寫入 `seedling_stems`。
- 將本次量測寫入 `seedling_records`。
- 將環境資料寫入 `seedling_cov`。
- `slroll` 沒有獨立正式大表，保留在本次工作資料與備份中供查核。
- 完成後重建 `seedling` 整併分析表。

頁面會顯示正式表最新 census、下一次應匯入 census、工作表 census、筆數及缺少日期筆數；警告尚未排除時不得執行匯入。

## 匯入後備份與清空工作表

這是每次 census 完成資料匯入大表後的收尾程序，不是一般的資料內容整理。系統先以本次調查年月建立備份表：

| 備份表 | 來源 | 用途 |
| --- | --- | --- |
| `slrecord_YYYYMM` | `slrecord2` | 保存本次第二次輸入的小苗工作資料 |
| `slcov_YYYYMM` | `slcov1` | 保存本次環境輸入資料 |
| `slroll_YYYYMM` | `slroll1` | 保存本次撿到環資料 |
| `seedling_YYYYMM` | `seedling` | 保存整理當時的正式整併資料快照 |

確認備份表已建立且筆數合理後，系統才清空 `slrecord`、`slrecord1／2`、`slcov1／2`、`slroll1／2`，讓下一次開啟相關文件頁時可依最新正式 census 建立新的工作名單。

為避免清錯調查資料，若工作表 census 與 `seedling_records` 最新正式 census 不一致，程序會停止。備份表已存在時不應直接覆蓋，須先查明是否已執行過本次清理。

## 操作後查核

- 以資料檢視確認 census、Trap、Plot、mtag、tag、Status 與筆數。
- 以資料下載核對完整 census 範圍。
- 確認軟刪除資料未錯誤出現在整併表。
- 記錄操作者、時間、修改原因、備份表及可回復方式。

程式與資料表對照見[程式維護對照](technical-maintenance.md#資料處理)。
