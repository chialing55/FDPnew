# 福山哈盆溪每木資料上傳

> 文件維護日期：2026-12-16
> 頁面：福山哈盆溪｜每木 → 資料上傳｜權限：具有該工作項目權限的管理員

本頁保存 1999 年歷史物種、植株背景及調查資料，供紀錄紙與後續調查流程使用。上傳時套用已確認的格式整理，不自動連結共用植物名錄。頁面依[資料上傳介面規範](../../../interface-specs/data-upload.md)。

## 上傳處理說明頁

資料上傳頁「匯入說明」提供「查看各資料表用途與上傳處理說明」連結，開啟獨立頁面 `admin.hapen.tree.upload.guide`（`/admin/hapen/tree/upload/guide`），並提供返回上傳連結。沿用登入、帳號核准、`scope:hapen,tree` 與管理員限制，主導覽維持「資料上傳」選取。版面沿用[流程與注意事項共用格式](../../../interface-specs/data-entry-notice.md)的頁首摘要（`workspace-note`／`workspace-notice-list`）、共用卡片 grid 與 `text_box` 卡片（`h2 + hr`），共同流程與較長的修正說明跨兩欄，不新增專屬樣式。內容包含各表用途、原始／主要資料分層、驗證與空值整理、小區衍生、已確認人工修正，以及後續工作表與重傳限制；不執行匯入或資料修改。頁面為 `resources/views/pages/hapen/tree/upload-guide.blade.php`。

## 目前狀態

CSV 上傳採原始／處理後資料分層。base 與 survey1999 保存原值於 `_raw`，產生處理後主要表供紀錄紙與後續流程使用；不另命名為 cleaned。物種表目前維持原上傳流程。雙次輸入名單另由第一次輸入頁初始化，特殊修改僅保存於工作表 alternote JSON，不修改上傳來源；點圖尚未實作。

## 可上傳資料

| 資料表 | CSV 欄位（順序固定） | 原始檔案資料筆數 |
| --- | --- | --- |
| `fs2ha_base` | tag, spcode, qx, qy, subquad, quadx, quady, plotx, ploty | 8,511 |
| `fs2ha_splist` | spcode, common_name_c, taxon_id, name_id, simple_name, family, genus, epithet, subsp_var, family_c, genus_c | 95 |
| `fs2ha_survey1999` | tag, stemid, branch, dbh, H, note | 11,985 |

筆數為初次來源檔盤點結果，更新來源後以實際上傳回報為準。

| 上傳資料集 | 原始資料表 | 處理後主要資料表 |
| --- | --- | --- |
| base | `fs2ha_base_raw` | `fs2ha_base` |
| 1999 調查 | `fs2ha_survey1999_raw` | `fs2ha_survey1999` |

raw 的 CSV 欄位以文字保存，保留原始 NA、空字串、前後空白及數字表示法，另記錄 source_file（原檔名）與 source_row（CSV 邏輯紀錄列號，表頭為第 1 列）。CSV 引號／分隔符由解析器解讀，不保存原檔的逐位元組格式；raw 不加入 subqx、subqy 等衍生欄位，也不改牌號或物種代碼。主要表結構維持原樣，不另外新增 cleaned 表。

- 使用 UTF-8 CSV，可含 BOM，單檔上限 10 MB；首列名稱及順序須相符，H 保留大寫。
- 各資料集獨立匯入。raw 或主要表任一已有資料就拒絕再次上傳；物種表仍只允許空表首次寫入。
- tag、stemid 均保存文字，保留尾碼及括號，不轉為數字。
- 原始 CSV 不含 id；各表的 id 是資料庫自動流水號，不是歷史植株識別碼。

## 處理流程

1. 選擇與卡片資料集相符的 CSV。
2. 驗證表頭、欄數、UTF-8 編碼、必要值、數字格式及文字長度；空白列略過。
3. 將原始欄位值與原檔名、來源列號準備寫入 raw，不先正規化原值。
4. 從同一份原始資料產生主要資料：去除前後空白，空字串與 NA 轉為 NULL，base 依 subquad 產生 subqx、subqy。
5. 僅對主要資料套用已確認的人工牌號、小區與備註修正，再將 base 中仍為 NULL 的 spcode 補為 UNKUNK。NA.0 等完整識別字串除已確認修正外保留。
6. 全檔驗證及整理通過後，確認 raw 與主要表皆為空，以同一 transaction 每批 500 筆先寫 raw、再寫主要資料；同一資料集的同時上傳會序列處理。
7. 成功時回報寫入筆數，頁面分別顯示原始及主要資料筆數；驗證錯誤回報列號與原因。若任一寫入失敗，兩層均回滾；驗證不通過的檔案不保存至 raw，須修正後重新上傳。

qx、qy、branch 為必要的非負整數；H 為可空的非負整數。quadx、quady、plotx、ploty 為可空 double，dbh 為必要 double。物種表 spcode 與調查表 stemid 不可空白；tag 可缺值，因來源中確實有缺牌號紀錄。

raw 完整保留來源重複識別碼與缺牌號資料；主要資料僅套用已確認修正，不為來源識別碼強制唯一鍵或外鍵。上傳成功不等於可全部用於紀錄紙；下游配對檢查另見[相關文件與紀錄紙](related-documents.md)。

## 上傳預處理與已確認的結構修改

### 缺少物種代碼（2026-12-02 確認）

`fs2ha_base.spcode` 空白或 NA 轉為 NULL 後，於人工牌號修正完成後補為 `UNKUNK`；已有物種代碼保留。此為未知物種識別，不推定正式物種，也不自動新增共用名錄連結。`fs2ha_splist.spcode` 仍為必要欄位，缺值時拒絕匯入。

### subquad 轉換（2026-12-02）

原 CSV 與 base_raw 維持九個來源欄位，僅在產生主要 base 時衍生兩個可空 unsigned tinyint 欄位：

| subquad 原值 | subqx | subqy |
| --- | --- | --- |
| A | 2 | 2 |
| B | 2 | 1 |
| C | 1 | 1 |
| D | 1 | 2 |
| 空白或 NA | NULL | NULL |

其他非空代碼拒絕匯入。raw 保留原始 subquad；主要表保留 subquad 欄位，NA2 依下述人工修正例外處理。

此規則由使用者確認，實作於 `TreeCsvImporter::parse()`。`2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php` 新增兩欄，並清空舊 base 供重新上傳。該 migration 執行前必須備份；rollback 只移除新增欄位，不還原刪除資料。splist 與 survey1999 不受清表影響。

### 缺牌號人工修正（2026-12-02 確認）

依使用者確認的植株與測量值配對，base 與 survey1999 在產生主要資料時使用以下規則；不修改 raw 或專案 CSV。

| 新 tag | base 原始比對條件（tag 為 NULL） | survey1999 原始比對條件 | 新 stemid |
| --- | --- | --- | --- |
| NA1 | spcode=BLASCO、qx=0、qy=8、subquad=B | tag=NULL、stemid=NA.0、branch=0、dbh=2.2 | NA1.0 |
| NA2 | spcode=NULL、qx=0、qy=1、subquad=NULL | tag=NULL、stemid=NA.0、branch=0、dbh=13.6 | NA2.0 |
| NA3 | spcode=ENGERO、qx=5、qy=18、subquad=B | tag=NULL、stemid=NA.0、branch=0、dbh=4.0 | NA3.0 |

判定依據為使用者提供的人工核對結果，目的為將三株分開並建立正確跨表對照；branch 保留 0，DBH、H 與其他未指定欄位不變。NA2 的物種代碼依缺值規則補為 UNKUNK；另依使用者確認，主要 base 的 subquad 設為 A、subqx/subqy 設為 2/2，主要 survey1999 的 note 追加「不確定在哪個小區」，保留既有備註且不重複追加。此補正也適用於來源已標記 tag=NA2 的資料。NA3 缺少的精確位置不推定。

NA2 此次已直接修正本機主要資料，不需重新上傳或執行 migration；raw 原始資料不變。後續上傳亦套用相同規則。

牌號對照實作於 `TreeCsvImporter::applyConfirmedCorrections()`，只對上述原始條件套用；已補好 tag 的修正版來源保留其 tag／stemid，不重新改號。NA2 的小區及備註修正於匯入處理中另行套用。其他缺牌號或不同測量值不自動套用此對照。

缺牌號與下節重號修正已於本機上傳時套用於主要表。往後重傳仍須核對三個新 tag 的主要 base 與 survey1999 均各有一筆，raw 保留舊牌號、stemid 正確且 branch=0，再重跑紀錄紙來源驗證。

### 10963 重號人工修正（2026-12-02 確認）

依使用者最新更正，PYRESH、DBH=12 那株改為字面牌號 10963(10964)；RANDCO、DBH=3.5 那株維持 10963。

- base：僅原 tag=10963、spcode=PYRESH、qx=8、qy=0、subquad=B 的列改為 tag=10963(10964)，位置與物種保留。
- survey1999：僅原 tag=10963、stemid=10963.0、branch=0、dbh=12 的列改為 tag=10963(10964)、stemid=10963(10964).0；branch 仍為 0，測量值、高度與備註不變。
- RANDCO 的 base 與 DBH=3.5 的調查列保留 10963／10963.0；不對所有 10963 全部改號。括號是 PYRESH 新牌號的一部分，必須完整保存。
- 實作於 `TreeCsvImporter::applyConfirmedCorrections()`；已改為 10963(10964) 的來源不再次修改。重傳後應核對兩株的背景與調查各唯一配對。

### 尚待確認或更新的原始資料問題

- 10963 重號及三筆缺牌號配對已在本機主要資料套用修正；raw 保留來源值。NA2 的小區設定為 A，但實際小區仍不確定；NA3 缺少精確位置。
- tag=0777、3265、3614 的來源 spcode 缺值，主要表以 UNKUNK 表示，紀錄紙輸出 unknown；實際物種尚待管理員確認。
- 紀錄紙讀取主要表，raw 保留原始內容；紀錄紙暫時排除不可靠配對，不等於 raw 已被修正。
- 2026-12-02 曾檢查非空 tag 的分枝：有 branch>0 者均有 branch=0，且無中間缺號。

## 重新上傳與重跑

1. 管理員確認修正版來源與修正依據，保存修改前後內容及理由。
2. 備份受影響資料庫；已有 raw 或主要資料時不允許直接覆寫，須由管理員依已授權的清理方式處理兩層資料。不要僅清主要表後重傳，也不要以修改後資料重建 raw。
3. 原則上只處理需要更新的表；涉及 tag、stemid 的跨表修正須同時確認 base 與 survey1999 的一致性。
4. 重新上傳後核對筆數與來源問題，再從相關文件頁重新產製紀錄紙。
5. record1／record2 為本次工作輸入表，初始化快照不隨來源重傳更新。若已有名單或輸入結果，須另外確認是否及如何重建，不能為了重傳來源而自動清空輸入資料。

## 操作後核對

- 核對 base 與 survey1999 的 raw、主要表筆數分別與原檔一致；中文及文字牌號未變形，raw 的 NA、空字串與前後空白保留。
- 抽查 A／B／C／D 轉換與缺值，確認新欄位不是手動添加在 CSV 中。
- 紀錄紙頁的可輸出筆數與排除筆數應等於 survey 總數；核對排除原因。
- 確認已存在資料時再次上傳會拒絕，原資料保留。

## 程式維護對照

- Controller：`app/Http/Controllers/Hapen/TreeUploadController.php`。
- 匯入服務：`app/Services/Hapen/TreeCsvImporter.php`。
- 頁面：`resources/views/pages/hapen/tree/upload.blade.php`。
- 建表：`2026_12_02_000001_create_hapen_tree_import_tables.php`；小區衍生欄位與清表：`2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php`。
- 原始表：`2026_12_02_000003_create_hapen_tree_raw_tables.php`，只新增兩張 raw 表，不將既有已修改資料回填為 raw，也不於 migration 自動清空主要表。主機部署若已有主要資料，須先備份並確認重傳安排。
- connection 為 hapen_tree，migration 從預設連線執行，紀錄保存在中央 ledger。
- 測試：`tests/Unit/HapenTreeCsvImporterTest.php`。目前不由 migration 自動匯入專案 CSV。

## 待辦事項

- [ ] 管理員確認歷史問題後更新來源資料，並重跑來源驗證。
