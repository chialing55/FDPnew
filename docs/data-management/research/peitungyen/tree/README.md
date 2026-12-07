# 北東眼山｜每木

> 文件維護日期：2026-12-07

目前為頁面與部署骨架階段。研究資料、schema、欄位及操作流程尚未提供，因此不從其他每木工作項目複製或推定。

## 頁面與權限

| 頁面 | 目前狀態 | 權限 |
| --- | --- | --- |
| 相關文件 | 占位頁，工作入口 | `peitungyen + tree` scope |
| 資料上傳 | 占位頁 | 管理員 |
| 資料輸入 | 占位頁 | `peitungyen + tree` scope |
| 資料處理 | 占位頁 | 管理員 |
| 資料檢視 | 占位頁 | `peitungyen + tree` scope |
| 資料下載 | 尚未開放，導覽隱藏且網址停用 | disabled |

## 資料範圍

- site：`peitungyen`；module：`tree`。
- route prefix：`/admin/peitungyen/tree`；route name：`admin.peitungyen.tree.*`。
- 資料庫 connection 與空資料庫：`pty_tree`；環境變數前綴：`DB_*_PTY_TREE`。
- 目前沒有研究資料表、Model、輸入 adapter、記錄紙或公開前台資料。

## 待辦事項

- [ ] 確認研究資料來源、schema、欄位型態、鍵值、關聯、空值及預設值，建立資料字典。
- [ ] 確認 census、植株識別、牌號、狀態碼、分枝及特殊值規則。
- [ ] 確認記錄紙、資料上傳、雙次輸入、比對、資料處理、檢視與下載需求。
- [ ] schema 確認後，以 `pty_tree` connection 的 migration 建立正式資料表。
- [ ] 依確認規格建立每木 adapter、穩定 record key、異動紀錄及需要的版本衝突保護。
- [ ] 功能完成後依新增研究工作項目 SOP 執行權限、路由、介面及 migration 驗收。
