# 專案開發指引

## 專案概況

- 專案名稱：台灣森林動態樣區研究成果平台，內部簡稱 FDP，包含公開前台、後台內容管理及資料管理系統。
- 網站用途：呈現福山、南仁山、壽山等樣區的研究成果與資訊，並提供每木、小苗、種子等調查資料的輸入、檢查、檢視、下載及資料修改。
- 使用對象：一般訪客、研究人員、網站管理者、調查助理及資料管理員。
- 正式網站：<https://fdps.tw>。
- 正式文件：`docs/`。

本專案為長期開發與維護的網站，應重視既有功能穩定性、資料完整性及後續維護便利性。

## 技術架構與目錄

- 後端：Laravel 12；套件要求以 `composer.json` 為準，鎖定版本以 `composer.lock` 為準。
- 頁面：Blade、Livewire 3、jQuery；表格輸入使用 Handsontable，圖片檢視使用 Fancybox，內容管理使用 Filament 3。
- PHP：開發及正式 Dockerfile 目前指定 PHP 8.3.36 FPM；Composer 最低要求為 PHP 8.2。
- Node.js：正式資源建置使用 Node.js 20；本機容器由系統套件安裝，版本以實際環境為準。
- Web Server：Nginx 搭配 PHP-FPM。
- 資料庫：目前開發及正式 Compose 均指定 MySQL 8.0，採多資料庫架構；Laravel 帳號與權限使用中央資料庫，研究資料使用各自的 connection。舊資料庫與相容層須依實際程式確認。
- 容器：本機使用 `Dockerfile`、`docker-compose.yml`；正式環境使用 `Dockerfile.prod`、`docker-compose.prod.yml`、`.env.production`。
- Model：`app/Models/`，研究資料 Model 依需要指定 connection。
- 路由：`routes/web.php`、`routes/auth.php`、`routes/web_admin_legacy.php` 等；由入口檔確認實際載入範圍。
- 頁面：`resources/views/` 下的 `layouts/`、`includes/`、`pages/`、`components/` 及 `livewire/`。
- Livewire 程式：`app/Http/Livewire/`；其他流程依既有 Controller、Service 及 Job 分工。
- 靜態資源：`public/` 下的 CSS、JavaScript、圖片等；原始建置資源位於 `resources/`。

遵循既有架構、套件版本、命名規則及設計方式，不擅自更換框架或升級主要套件。

## 開發與正式環境

### 本機開發

- 開發環境背景：Windows、WSL2 Ubuntu、VS Code；實際執行以專案 Docker Compose 設定為準。
- 本機存取網址：`http://172.31.150.21:8080/`。
- 資料管理系統登入：`/login`；內容管理登入：`/cms/login`。
- 環境設定檔：`.env`，包含多組資料庫連線。
- 目前工作目錄為本機開發環境，並非正式網站主機。

### 正式部署

- 平台背景：Linode Linux 主機，發行版以主機實際環境為準。
- 主機 IP：`139.162.91.125`；主機 HTTP 位址：`http://139.162.91.125`；正式網域為 `https://fdps.tw`。
- SSH 登入：`ssh chialing@139.162.91.125`。使用者表示此工作環境已有 SSH key；實際使用前確認金鑰位置，不將私鑰內容寫入文件或回報。
- 正式環境更新由使用者自行執行；上述連線資訊不代表授權代理登入或部署。
- 部署目錄背景：程式位於 `/srv/fdp/app`，大型資料位於 `/srv/fdp/FDPfiles`、`/srv/fdp/SSPfiles`；實際掛載以環境變數及 Compose 設定為準。
- 服務包含 app、scheduler、queue、Nginx、MySQL、phpMyAdmin，實際配置以 `docker-compose.prod.yml` 為準。
- phpMyAdmin 預設僅綁定主機本機位址，透過 SSH Tunnel 存取。
- 部署流程：取得程式更新後，依修改內容重新建置或重建 app、scheduler、queue，並按需要重建 Laravel 快取。
- 新增資料庫連線須同步檢查 `.env`、`.env.production` 及相關範本。
- 部署參考：根目錄 `PRODUCTION_DOCKER.md`；資料庫及備份規範見 `docs/data-management/operations/research-databases.md` 與 `docs/data-management/operations/backup.md`。

下列為既有維運背景，無法僅由程式庫確認，調整前須核對主機現況：

- 主機及資料庫時區維持 UTC；Laravel 應用時區依設定檔處理。
- 大型檔案先前約為 FDPfiles 33 GB、SSPfiles 656 MB；容量會變動，不視為目前量測結果。FDPfiles 接近 45–50 GB 時，原規劃評估 Object Storage。
- Linode 每日備份全部 MySQL 資料庫、Laravel storage 及 public 檔案，保留 3 天；Synology NAS 每日拉回備份與大型資料檔案，並以 Btrfs 快照保存。

## 正式環境相容性與安全

- 不將本機網址、IP、Port 或絕對路徑寫死於程式，環境差異透過環境變數或設定檔管理。
- 新增套件前，確認正式環境版本及相容性。
- 注意 Linux 檔案名稱大小寫、權限，以及 Docker 服務名稱、網路與 Volume 設定。
- 涉及上傳、照片儲存及下載時，確認正式環境的儲存方式及路徑。
- 未經使用者授權，不修改正式環境設定、部署腳本或容器架構，不連線、操作或部署至正式主機。
- 不擅自執行可能造成資料遺失的資料庫指令。
- 不將密碼、API Key、Token 或其他機密資訊寫入程式、文件或回報；機密環境檔不得提交至 Git。
- 資料庫部署與 migration 依 `docs/data-management/operations/research-databases.md`：從預設連線執行 migration，中央 ledger 統一追蹤；執行前先稽核與備份。

所有程式修改均須考量正式環境相容性；未實際於正式環境測試，不得宣稱正式環境已驗證正常。

## 文件導向開發

以 `docs/` 中的正式文件及使用者最新確認的需求作為開發依據。

### 開發前

- 閱讀與本次任務相關的文件及程式。
- 確認功能規格、頁面設計、資料結構及操作流程。
- 如文件、程式與需求存在矛盾，先提出討論，不自行決定何者正確。

### 開發中

- 依已確認的規格實作，僅修改本次任務相關的程式。
- 遵循既有頁面風格、共用元件及操作方式。
- 不擅自新增功能、套件、抽象層或重構無關程式。
- 每完成一個主要功能或階段，重新檢視相關文件，確認實作未偏離規格。
- 若需變更原有規格，先與使用者確認。

### 開發完成後

- 比對文件與實際程式，確認功能、操作流程、資料驗證及權限符合規格。
- 執行與修改範圍相關的必要測試，確認未影響既有功能。
- 檢查正式環境相容性及部署需求。

### 文件維護

- 已確認的規格變更應同步更新相關文件，並檢查其他文件是否過時或矛盾。
- 不得修改原有規格來配合錯誤實作，也不將尚未確認的討論內容寫入正式規格。
- 待辦事項記錄於各系統或研究分類 README 的「待辦事項」，詳細設計留在對應文件。

## 溝通與開發效率

- 使用繁體中文溝通，回覆簡潔，避免重複說明。
- 區分需求討論與實作，討論階段不擅自修改程式。
- 優先採用簡單、直接且容易維護的實作。
- 優先閱讀任務相關文件與程式，避免不必要的重複搜尋、讀取及測試。
- 除錯先確認根本原因，避免反覆猜測及修改。
- 影響實作的重要資訊不明確時，先提出問題，不自行假設。

## 完成回報

每次完成開發任務後，簡要說明：

- 完成功能、修改內容及涉及檔案。
- 文件規格比對結果與文件更新情況。
- 測試結果及未驗證事項。
- 正式環境影響與部署注意事項。
- 是否需要執行 migration、重新建置、重啟容器或調整環境變數。
