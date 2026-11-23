# 福山死亡率｜原始資料匯入整理

> 文件維護日期：2026-11-20

本頁處理已存在於 `fs_mortality.import_stage` 的歷史原始資料。頁面從 `import_stage` 開始整理，目前沒有選檔或上傳檔案的功能。

## 1. 判斷處理 census

系統讀取 `import_stage` 第一筆有效日期的年份，再以 `censuses.survey_year` 找出對應 census。日期無法判讀或找不到年度設定時，停止後續資料匯入大表。

## 2. 基本處理

- 若已有任一筆 `qx`，視為基本處理已執行，不重複執行。
- 統計 `q20` 空白或不含逗號的異常筆數。
- 將 `map = '='` 改為 `q20`。
- 將 `q20` 拆成 `qx`、`qy`。
- 將 `q10` 的 `<^`、`<v`、`>^`、`>v` 轉為 `subqx`、`subqy`。
- 將 `stemid` 正規化為 `111111.0`、`111111.1` 等格式。

完成後回報各欄位更新筆數與異常 `q20` 筆數。

## 3. 同步 `tree_individuals`

- 必須先完成基本處理，且 `import_stage` 必須有 `stemid`。
- 相同 `stemid` 只處理一次。
- 新 stem 寫入 `tree_individuals` 並設為 `is_active = 1`。
- 已存在的 stem 重新確認為啟用狀態。
- 原本啟用、但本批 `import_stage` 未出現的 stem 改為 `is_active = 0`。

頁面回報新增、更新／重新啟用及停用筆數。執行前須確認 `import_stage` 是完整名單。

## 4. 整理調查人員

- census 必須是大於或等於 1 的整數。
- 若 `import_stage.team_id` 已有資料，視為已處理，不重複執行。
- 將 `people` 依 `、` 拆分、清理並去除重複姓名。
- 不存在的人名新增至 `people`。
- 依同一 census 的人員組合尋找或建立 `teams`、`team_members`。
- 將對應的 `team_id` 回填至 `import_stage`。

## 5. 整理 Comments

- 將 `comments` 依 `;`、`,`、`；`、`，` 拆成多個項目。
- 每個項目都必須能對應啟用中的 `comment_options.comment_en`。
- 全部對應成功才寫入 `comments_json`，並清空原 `comments`。
- 任一項無法對應時，整列略過，留待整理頁人工確認。
- 多個 comments 可以一起寫入 JSON；結果另行統計多項備註筆數。

## 6. 匯入正式 `census_records`

匯入前檢查：

- census 為大於或等於 1 的整數，且存在於 `censuses`。
- 該 census 尚未存在於 `census_records`，避免重複匯入。
- `comments` 已全部完成整理，不再有待轉換文字。
- `import_stage` 至少有一筆同時具備 `stemid` 與 `team_id` 的資料。
- `import_stage.date` 能判斷出唯一年度，且與 `censuses.survey_year` 相符。

資料匯入大表時：

- 找不到對應 `tree_individuals.stemid` 的資料會略過並列出 stemid。
- 依 `stemid + census` 新增或更新 `census_records`。
- Status `OK` 轉為 `A`，Mode 轉為 `S`，Branches 設為 100；其他空白 Status 轉為 `NF`。
- `comments_json` 寫入 `census_record_comments`。
- `stem_corrections_json` 寫入 `stem_corrections`，保留欄位、舊值與新值。
- census 設定為不調查 DBH 時，依 `dbh_census` 回填 DBH。
- 正式寫入包在 transaction 中。

完成後回報新增、更新、備註、修正及略過筆數。資料匯入大表前應先處理無法對應的 comments、缺少 team 或缺少 tree individual 的資料。
