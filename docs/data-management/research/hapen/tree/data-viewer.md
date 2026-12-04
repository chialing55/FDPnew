# 福山哈盆溪每木資料檢視

> 文件維護日期：2026-12-03

> 頁面：福山哈盆溪｜每木 → 資料檢視｜權限：具有該工作項目權限的使用者

檢視上傳後的 1999 年歷史資料，依[資料檢視介面規範](../../../interface-specs/data-viewer.md)使用共用摘要、篩選、排序及分頁。這不是 2027 年新調查輸入結果，也不直接讀取 raw 原始表。

## 資料來源與欄位

以 `hapen_tree.fs2ha_survey1999` 為主，依 tag 左連接 `fs2ha_base`，再依 spcode 左連接 `fs2ha_splist`。每列為一筆枝幹調查紀錄，不合併分枝。

畫面欄位順序為 qx、qy、subquad、subqx、subqy、tag、b、csp、dbh、H、note；先顯示位置，再顯示植株及調查資料，篩選欄位依相同順序排列。

| 顯示欄位 | 來源 | 篩選 |
| --- | --- | --- |
| tag | survey1999.tag | 文字前綴 |
| b | survey1999.branch | 下拉選單 |
| qx、qy | base.qx、base.qy | 各自下拉選單；為樣區編號，不是植株座標 |
| subquad | base.subquad | 下拉選單 |
| subqx、subqy | base.subqx、base.subqy | 各自下拉選單 |
| csp | splist.common_name_c | 文字包含 |
| dbh | survey1999.dbh | 數值比較 |
| H | survey1999.H | 數值比較；歷史高度資料 |
| note | survey1999.note | 僅顯示，不篩選或排序 |

base.spcode 為 UNKUNK 時，csp 顯示 `unknown`，不要求物種表有該代碼。其他無對應資料及 NULL 顯示空白，不猜測物種或位置。與紀錄紙不同，本頁不排除缺少背景或物種對應的調查列，方便查核；若來源 tag 或 spcode 重複造成多筆連接，會呈現對應列，應由資料管理者處理來源，不任選一筆。

## 操作

1. 進入資料檢視後顯示調查年度 1999、篩選結果總數與資料表；每頁 50 筆，於資料庫階段分頁。
2. 在欄名下方輸入或選擇篩選條件；條件同時套用，變更後回到第 1 頁。下拉選單以 all 取消篩選，文字或數值欄清空即取消。
3. dbh、H 可選擇 `>`、`≧`、`=`、`≦`、`<`。無效或空白數值不套用；NULL 不符合數值比較。
4. 點選除 note 外的欄名排序，再點同欄切換升降冪。排序欄位及數值運算子均使用白名單。預設依 qx、qy、文字 tag、branch 及來源 id 穩定排序。
5. 使用表格上方共用分頁切換上一頁、下一頁或指定頁碼。查詢期間顯示 loading；無結果時仍顯示表格及空資料提示。

下拉選項來自相同三表連接範圍，不受目前頁碼影響；摘要總數套用目前篩選。寬表格僅於 `.data-table-wrap` 水平捲動，note 保留完整內容。所有操作唯讀，不修改 raw、主要表或紀錄紙資料。

## 維護與驗證

- 入口：`admin.hapen.tree.viewer`，保留登入、帳號核准及 `scope:hapen,tree` 限制。
- 元件：`app/Http/Livewire/Hapen/TreeDataviewer.php`。
- 頁面：`resources/views/pages/hapen/tree/workspace.blade.php` 與 `resources/views/livewire/hapen/tree-dataviewer.blade.php`。
- 測試：`tests/Unit/HapenTreeDataviewerTest.php`，涵蓋三表連接、未知物種、缺少對應資料、分頁、欄位組合篩選、數值比較、排序白名單及空結果。
- 本頁不需新增資料表或 migration；雙次輸入使用另建的 record1／record2，本頁仍只顯示 1999 年歷史資料。
- 2026-12-03 本機核對：11,985 筆、每頁 50 筆、共 240 頁，完整工作項目頁可正常渲染；資料更新後以即時查詢為準。
