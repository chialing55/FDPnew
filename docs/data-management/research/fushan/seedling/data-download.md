# 福山小苗資料下載

> 文件維護日期：2026-12-17

> 權限：具有福山小苗工作項目及資料下載功能權限的使用者

本頁依 census 範圍輸出福山小苗正式資料。

## 下載方式

1. 在「從」選擇起始 census。
2. 在「到」選擇結束 census。
3. 確認所選範圍；系統自動以較小 census 為起點、較大 census 為終點，反向選擇亦可。
4. 按「下載 txt」。

下拉選單同時顯示 census 與調查年月；沒有正式調查資料時不提供下載。

## 資料來源

下載查詢下列正式資料：

- `seedling_records`：census、調查日期、量測、Status、Recruit 與 Note。
- `seedling_stems`：mtag、tag、小苗數量 ind 與 Sprout。
- `seedling_individuals`：Trap、Plot、物種（csp 與物種代碼 spcode）及位置。

三張表依 tag 與 mtag 連接，並排除已軟刪除的 records、stems 與 individuals。下載不是直接匯出第一次、第二次輸入工作表，也不是匯出 `seedling` 整併檢視表。

## 檔案格式與範圍

- 檔名格式為 `seedling_all_data_起始census_結束census_YYYYMMDD.txt`，起訖採整理後的較小值與較大值。
- 檔案包含 UTF-8 BOM，使用 Tab 分隔，第一列為英文欄位名稱。
- 檔案內容涵蓋所選起訖 census，並依 census、Trap、Plot、tag 排列。
- 個體、枝幹與調查紀錄是一對多關係，分析時應使用 mtag、tag 與 census 正確連接。
- 欄位中的特殊數值須依[福山小苗資料說明](data-spec.md#四調查欄位與代碼)判讀，空白不可一律轉為 0。

## 下載欄位

欄位依序為：

`census`、`year`、`month`、`date`、`trap`、`plot`、`tag`、`mtag`、`csp`、`sp`、`ht`、`cotno`、`leafno`、`ind`、`note`、`recruit`、`status`、`sprout`、`x`、`y`。

Status 為 A（存活）、G（見環不見苗）、D（死亡）、N（消失）；Recruit 為 R／O／T／S／N，S 表示原小苗長大至 DBH > 1 cm。空白與各代碼意義不同，詳細定義見[資料說明](data-spec.md#四調查欄位與代碼)。

流水號 `id`、更新帳號 `updated_id`、軟刪除欄位及時間戳記屬系統維運資料，不匯出。

後台資料下載頁下方顯示各下載欄位的中文意義與來源資料表。

頁面依共用資料下載版型使用一般說明框、`workspace-content-body--standard`、共用資料範圍排列與欄位說明表，不保留頁面專屬 CSS。

## 下載後查核

- 核對檔名、起訖 census、最早與最晚調查年月。
- 核對筆數及同一 tag 在各 census 的出現狀況。
- 確認軟刪除資料未被輸出。
- 保存產檔日期、使用目的及分析程式版本。

2026-12-14 已於本機以實際下載端點產生 census 1–60 的 TXT 並與正式三表逐欄核對：19 欄、114,095 筆，無欄數或內容差異；三表任一層已軟刪除的 66 筆關聯資料未輸出，特殊數值原樣保留，UTF-8 BOM 與 Tab 格式正確。此為本機核對結果，不代表正式主機已驗證。2026-12-17 新增 `sp`（`seedling_individuals.spcode`，未知或暫定種為 `UNKUNK`）後為 20 欄，本機 census 60 下載 2,341 筆 sp 皆有值。

完整輸出程式位置見[程式維護對照](technical-maintenance.md#資料下載)。
