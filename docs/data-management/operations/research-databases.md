# 研究工作項目資料庫部署

> 分類：資料管理系統／系統維運

研究資料庫由部署環境建立；Laravel migration 只管理資料表，不以應用程式帳號建立資料庫。

## 資料庫帳號（2026-12-23 決議）

| 帳號 | 用途 | 權限 |
| --- | --- | --- |
| `laravel` | 中央資料庫與前台網站：預設連線、`mysql_web` | `laravel`、`web` |
| `fushan` | 網站程式存取研究資料：`FIRST`～`SIXTH`、`FS_*`、`NJS_*`、`HAPEN_TREE`、`PTY_TREE`、`PLANT_CATALOG` | 各研究資料庫 `ALL PRIVILEGES`，無全域權限 |
| `chialing` | 管理者於 phpMyAdmin 手動維護 | 全域權限 |
| `root` | 建立資料庫、授權、備份 | 僅在 MySQL 容器內使用 |

- 環境檔只在 `DB_USERNAME_FIRST`／`DB_PASSWORD_FIRST` 寫研究帳號，其他研究連線以 `${DB_USERNAME_FIRST}`／`${DB_PASSWORD_FIRST}` 引用；`DB_*_WEB` 引用 `${DB_USERNAME}`／`${DB_PASSWORD}`。範本見 `.env.production.example`。
- 新增研究資料庫時，由管理帳號建立資料庫並授權給 `fushan`：

```sql
GRANT ALL PRIVILEGES ON `<資料庫>`.* TO 'fushan'@'%';
```

- 在此 MySQL 上，`REVOKE ALL PRIVILEGES ON *.*` 會連同資料庫層級權限一起收回；調整全域權限後須重新授權各資料庫。
- 修改 `.env.production` 後須重新建立 app、scheduler、queue 容器，設定才會生效。
- 2026-12-23 已於本機與正式主機收回 `fushan` 的全域權限並授權 14 個研究資料庫；主機 `.env.production` 已改為上述寫法（修改前備份 `.env.production.bak-20261223-db-account`），WEB 改用 `laravel` 須待容器重新建立後生效。

### 待辦事項

- [ ] 正式容器重新建立後，確認各研究頁與前台正常，再收回 `fushan` 對 `web` 的暫時權限，以及 `laravel` 對研究資料庫的權限（`fs_*`、`ss_plot`、`njs_seedling`、`fs_geo_tree_survey` 等）；確認後刪除主機上的 `.env.production.bak-20261223-*` 備份。
- [ ] `fushan@localhost` 帳號是否仍需要。
- [ ] `docker/mysql/init/00-create-production-databases.sh` 只授權 `MYSQL_USER`，且缺 `FS_GEO_TREE_SURVEY`、`PTY_TREE`、`PLANT_CATALOG`；改為研究資料庫授權 `fushan`（部署腳本，修改前確認）。

## 2026-12-07 新增資料庫

```sql
CREATE DATABASE `pty_tree`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

建立後，依環境範本設定 `DB_*_PTY_TREE`，供北東眼山每木使用。本階段只建立空資料庫與 `pty_tree` 連線；研究 schema 確認後，才以指定 connection 的 migration 建立資料表。

## 2026-11-20 新增資料庫

```sql
CREATE DATABASE `hapen_tree`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE DATABASE `njs_mortality`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

建立後，依 `.env.example` 設定：

- `DB_*_HAPEN_TREE`：福山哈盆溪每木。
- `DB_*_NJS_MORTALITY`：南仁山樹木健康。

本階段只建立空資料庫與連線。研究欄位、索引、外鍵及匯入流程確認後，再以指定 connection 的 migration 建立資料表；不得直接複製福山每木或福山死亡率資料表。

## Migration 追蹤規則

- 所有 migration 統一由預設連線執行，紀錄只存於 `laravel.migrations`。
- migration 內可使用 `Schema::connection(...)` 或 `DB::connection(...)` 修改研究資料庫，但不可用 `php artisan migrate --database=<研究連線>`。
- 部署前先執行 `php artisan migration:audit`，備份所有資料庫後才執行 `php artisan migrate --force`，完成後執行 `php artisan migration:audit --fail-on-pending`。
- SQL 還原時，schema、資料與 `laravel.migrations` 必須來自同一份備份。若突然出現大量 Pending，不可直接 migrate，應先比對實際 schema。
- 容器重建不應初始化或覆寫既有 MySQL volume；`initdb` 只可用於全新的空資料目錄。

