# 研究工作項目資料庫部署

> 分類：資料管理系統／系統維運

研究資料庫由部署環境建立；Laravel migration 只管理資料表，不以應用程式帳號建立資料庫。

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

