# 新增研究工作項目 SOP

> 分類：資料管理系統／系統維運

本文件規範新增後台研究工作項目的共同流程。研究專屬欄位、資料表、記錄紙及處理規則，應另寫於各研究文件，不得從名稱相近的既有研究直接推定。

## 一、先確認識別名稱

新增前確認並記錄：

- 對外顯示名稱。
- 後台 site code 與 module code。
- route prefix 與 route name。
- 程式資料夾名稱。
- 獨立資料庫 connection、環境變數及資料庫名稱。
- 是否需要新增後台 site 或 module。
- 是否需要公開前台樣區；未明確要求時不得寫入 `mysql_web`。

## 二、建立後台權限資料

1. 新 site 或 module 使用 migration `updateOrInsert`，不得只在單一環境手動新增。
2. 在 `config/work.php` 加入工作項目。
3. 工作選擇頁補上顯示名稱、圖片設定及順序。
4. 路由群組套用 `scope:{site},{module}`。
5. 資料上傳、資料處理及資料下載預設同時套用 `admin` middleware 並在介面對非管理員隱藏。
6. 寫入、更新及刪除操作的伺服器端路由也必須檢查權限，不得只隱藏連結。

## 三、建立資料庫連線

1. 在 `.env.example` 加入完整連線變數。
2. 在 `config/database.php` 加入 connection。
3. 在部署文件記錄空資料庫名稱、字元集及定序。
4. 研究 schema 未確認前只建立空資料庫，不建立猜測性的資料表。
5. 正式資料表以指定 connection 的 migration 管理。

## 四、建立程式骨架

1. 依 site 建立頁面資料夾；研究模組可再建立下一層資料夾。
2. 建立 controller、具名路由、layout 或共用工作區 layout。
3. 工作項目根網址直接導向「相關文件」。
4. 頁籤名稱與順序依[工作項目介面規範](../interface-specs/workspace.md)。
5. 導覽使用 `x-workspace-navigation`，layout 以具名 route 或 page key 設定 `active` 與 `activeChild`；禁止在個別頁面用 script 指定 `.listN.now`。
6. 未確認的頁面可顯示占位說明，但不得複製其他研究的資料欄位或處理流程。

## 五、公開前台邊界

後台主要資料庫的 `sites` 用於帳號所屬樣區及工作權限；公開網站的樣區資料位於 `mysql_web`，兩者不會自動同步。只新增內部工作項目時，不建立公開 `pages`、公開 site、導覽項目或首頁卡片。

## 六、建立技術文件

1. 在 `docs/data-management/research/<site>/<module>/` 建立工作項目資料夾。
2. 建立 `README.md`，先記錄用途、狀態、頁面與權限、資料庫及待補項目。
3. 在 `research/<site>/README.md` 與 `research/README.md` 加入索引。
4. 工作項目專屬文件放在該資料夾；可跨樣區使用的研究規格移至 `research/shared/<module>/`。
5. 搬移既有文件後，檢查所有相對連結與上層索引。

## 七、驗收

- [ ] 工作卡片只對具有 scope 的使用者顯示。
- [ ] 工作入口進入相關文件。
- [ ] 一般使用者看不到且無法直接進入管理員頁面。
- [ ] 寫入、更新、刪除及下載端點均符合權限規格。
- [ ] 頁籤名稱與順序符合介面規範。
- [ ] 第一層及第二層頁籤會依 route／page key 自動顯示正確選取狀態。
- [ ] 個別頁面沒有重複的導覽 HTML 或寫死 `.listN` 的選取 script。
- [ ] 新連線可由部署環境正確讀取。
- [ ] migration 可執行並可安全回復。
- [ ] route、Blade、PHP 語法及相關測試通過。
- [ ] 樣區索引、工作項目 `README.md` 及更新記錄已補充。
