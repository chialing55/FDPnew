# 新增研究工作項目 SOP

> 文件責任：本文件只說明新工作項目的建立順序與驗收流程。頁面及元件的最終契約由 `interface-specs/` 定義；研究實際欄位、adapter、分頁參數與維護狀態寫入該研究文件。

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
5. 資料上傳與資料處理預設套用 `admin` middleware；資料下載在 `config/data-management.php` 設定 `scope`、`admin` 或 `disabled`，route 統一套用 `project-feature:site,module,download`，導覽使用相同的 `featureAccess`。
6. 寫入、更新及刪除操作的伺服器端路由也必須檢查權限，不得只隱藏連結。

## 三、建立資料庫連線

1. 在 `.env.example`、`.env.production.example` 及 `.env.testing.example` 加入完整連線變數，並依環境更新未納入版本控制的實際環境檔；正式 Docker 使用 `.env.production`。
2. 在 `config/database.php` 加入 connection。
3. 在[研究工作項目資料庫部署](research-databases.md)記錄空資料庫名稱、字元集及定序。**新研究資料庫須由部署人員以 MySQL 管理帳號手動建立；migration 不負責 `CREATE DATABASE`。** 各環境分別確認，不因本機已建立就認定正式環境已有資料庫。
4. 確認研究連線使用的 MySQL 帳號與既有部署慣例一致，並由管理帳號檢查、補齊該帳號對新資料庫的權限。研究連線使用 `fushan`（僅研究資料庫權限），中央與前台網站使用 `laravel`（[資料庫帳號](research-databases.md#資料庫帳號2026-12-23-決議)）；新增研究連線以 `${DB_USERNAME_FIRST}`／`${DB_PASSWORD_FIRST}` 引用，不直接套用中央 `DB_USERNAME`／`DB_PASSWORD`，也不使用管理帳號。
5. 研究 schema 未確認前只建立空資料庫，不建立猜測性的資料表；確認後，資料表以指定 connection 的 migration 管理。新增後台 site／module 的 migration 只建立中央權限資料，不代表研究資料庫已建立。
6. 正式環境修改 `.env.production` 後，重新建立使用此環境檔的 app、scheduler、queue 容器，再清除／重建 Laravel 設定快取；不以單純 restart 取代環境變數更新。確認實際連線的資料庫、帳號及權限後，再依部署文件稽核、備份並執行 migration，不重建既有 MySQL volume。
7. 所有 migration 從預設連線執行，ledger 統一記錄於 `laravel.migrations`；研究資料表操作仍使用各 migration 指定 connection 的帳號。不得使用 `migrate --database=<研究連線>`，也不得將 ledger 所在資料庫名稱視為所有研究連線的帳號。

## 四、建立程式骨架

1. 依 site 建立頁面資料夾；研究模組可再建立下一層資料夾。
2. 建立 controller、具名路由、layout 或共用工作區 layout。
3. 工作項目根網址直接導向「相關文件」。
4. 頁籤名稱與順序依[工作項目介面規範](../interface-specs/workspace.md)。
5. 導覽使用 `x-workspace-navigation`，layout 以具名 route 或 page key 設定 `active` 與 `activeChild`；禁止在個別頁面用 script 指定 `.listN.now`。
6. 未確認的頁面可顯示占位說明，但不得複製其他研究的資料欄位或處理流程。

### 資料輸入頁必要結構

新增工作項目不得先建立研究專屬舊式表格再等待日後重構；第一次實作即須符合[資料輸入與修改介面規範](../interface-specs/data-editing.md)及[Handsontable 規範](../interface-specs/handsontable.md)：

- 頁面使用 workspace 外框、標準頁首、`x-data-entry.note` 與 `x-data-entry.handsontable`。
- 使用 `HandsontableEntrySession`；有實際顯示分頁才使用 `HandsontablePaginationDraft`。
- 研究設定明確提供是否分頁與 `pageSize`，共用元件不寫入研究數字。
- 換頁與換工作單位共用未儲存 guard。
- 儲存畫面狀態使用 `DataEntrySaveState`；研究驗證與結果語意放研究 adapter。
- 後端回傳標準結果與結構化錯誤，成功後以前端公版套用後端最新資料。
- 正式資料修改使用穩定 record key；若可能多人同時操作，端點須實作版本比對、HTTP 409 衝突回應及長期修改紀錄。
- 研究專屬欄位、自動帶值、特殊值、transaction 與完成條件寫入研究文件。

既有工作項目不得套用本節直接全面重寫，應改依[既有資料輸入介面公版化 SOP](migrating-existing-data-entry.md)逐頁遷移。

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
- [ ] 正式資料修改與刪除具有穩定識別、稽核紀錄；需要並行保護時已驗證版本衝突不會靜默覆蓋。
- [ ] 頁籤名稱與順序符合介面規範。
- [ ] 第一層及第二層頁籤會依 route／page key 自動顯示正確選取狀態。
- [ ] 個別頁面沒有重複的導覽 HTML 或寫死 `.listN` 的選取 script。
- [ ] 新連線可由部署環境正確讀取。
- [ ] 各部署環境已由管理帳號手動建立研究資料庫，字元集與定序符合規格，研究連線帳號具有必要權限。
- [ ] 正式 `.env.production` 已補齊，容器環境變數及 Laravel 設定快取已更新，研究連線帳號符合主機既有慣例。
- [ ] migration 可執行並可安全回復。
- [ ] route、Blade、PHP 語法及相關測試通過。
- [ ] 樣區索引、工作項目 `README.md` 及更新記錄已補充。
