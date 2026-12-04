# 新研究物種資料連結流程

> 文件維護日期：2026-12-02
> 適用範圍：新樣區、新研究工作項目的物種名錄建置，以及既有研究移轉至共用植物名錄。

本文件依既有 migration、`SiteSpecies` Model 與福山物種同步服務整理，供新增研究參考。各研究仍須確認來源名錄、納入範圍及分類對照；本文不代表已替任何新研究執行同步。

## 一、先區分三層資料

| 資料表 | 責任 | 識別與關聯 |
| --- | --- | --- |
| `plant_catalog.taiwan_checklist` | 共用植物分類資訊，如學名、科、屬、生長型 | `spcode` 為分類對照鍵 |
| `plant_catalog.site_species` | 某樣區使用的內部物種代碼、中文名及分類對照 | 唯一鍵為 `(site, spcode)`；`code` 對應 `taiwan_checklist.spcode` |
| `plant_catalog.species_research_links` | 某樣區的物種屬於哪些研究 | 唯一鍵為 `(site, spcode, research_code)`；`(site, spcode)` 外鍵連到 `site_species` |

注意：兩個 `spcode` 不必相同。`site_species.spcode` 是研究既有代碼，`taiwan_checklist.spcode` 是分類名錄代碼；透過 `site_species.code` 連結，不能因欄位同名而直接混用。

```text
研究資料的物種代碼
  → site_species (site + spcode)
      ├─ code → taiwan_checklist.spcode → 學名與分類資訊
      └─ site + spcode → species_research_links → research_code
```

研究來源物種表可保留匯入時的名稱及分類資訊供追溯。已改接共用名錄的功能，分類顯示應從 `taiwan_checklist` 取得，不以來源表的舊分類當作自動備援。

## 二、確認來源與研究範圍

1. 確認系統已設定的 site 與研究代碼。例如哈盆溪每木為 `site = hapen`、`research_code = tree`。研究代碼沿用既有慣例，例如種子雨使用 `seed`，不直接由 module 名稱猜測。
2. 指定來源物種名錄及實際調查資料表，確認哪些物種應納入研究：完整來源名錄、實際出現物種，或已確認的合法輸入名錄。各研究須明訂，不一律採「全部物種」。
3. 盤點來源的重複代碼、空代碼、同碼異名、未知代碼，以及調查資料中未出現在來源名錄的代碼。
4. 產生待匯入對照清單，至少保留來源表、來源代碼、中文名、候選 checklist 代碼、比對依據、處理結果與未解決原因。

未知代碼與空值不建立正式研究物種連結。既有同步服務排除 `UNK*`、`NOTHING` 及空代碼；其他特殊代碼依研究資料定義確認。研究原始資料中的未知紀錄仍須保留，不為了建立連結而刪除。

## 三、建立分類對照

| 目標欄位 | 來源與規則 |
| --- | --- |
| `site_species.site` | 已確認的系統 site code |
| `site_species.spcode` | 研究來源物種代碼；保留原代碼，不因學名更新而重編 |
| `site_species.csp` | 已確認的樣區中文名，去除前後空白 |
| `site_species.code` | 經驗證存在於 `taiwan_checklist.spcode` 的分類鍵 |
| `species_research_links.research_code` | 已確認的研究代碼 |

比對順序參考既有福山同步服務：

1. 優先驗證來源已有的分類代碼是否能對到 `taiwan_checklist.spcode`。
   若來源提供 TaiCOL `taxon_id`，可用它比對 `taiwan_checklist.taicol_taxon_id`，取得 checklist 的 spcode。taxon ID 可能對應多列歷史代碼，須再依下一步確認是否能收斂為唯一現行分類。
2. 若使用 `spcode_current` 轉到現行分類代碼，須確認最終代碼存在於 checklist，並保留原對照資訊供追溯。
3. 沒有有效代碼時，可依中文名找候選；僅在候選可唯一對應同一現行分類且依據充分時採用。
4. 同名多種、找不到分類或代碼與名稱矛盾者列入人工核對，不自行選第一筆，不以模糊名稱比對直接寫入。

既有 schema 允許 `site_species.code` 為 NULL，且沒有建立到 checklist 的資料庫外鍵；這不代表分類對照已完成。未解決項目應明列，是否先保存未連結物種及是否開放輸入，依該研究已確認規格決定。

## 四、寫入順序與更新原則

1. 確認 `plant_catalog` 三張共用表已存在。新研究通常只新增資料，不為各研究另建一套同用途共用表。
2. 備份並先做只讀盤點，列出預計新增、更新、略過與待確認的筆數。
3. 先寫入 `site_species`，使用 `(site, spcode)` 比對既有資料；遇到既有中文名或分類對照不同時先核對，不直接覆蓋人工維護成果。
4. 再依已確認的研究範圍寫入 `species_research_links`。先確認對應樣區物種已存在，避免外鍵錯誤。
5. 兩張表都在 `plant_catalog` connection 中操作，可使用同一 transaction 保持一致；寫入應可重複執行而不產生重複資料。
6. 不刪除其他 site 或研究的連結。同一樣區物種可同時屬於多個研究；研究停用不等於刪除樣區物種。

既有 migration 有使用 `upsert` 的案例，但其覆寫欄位不可直接套用到所有新研究。福山同步服務會重建整個 `site = fushan` 的研究連結，屬於福山專用流程；新研究不可直接呼叫該服務或照抄其刪除範圍。

固定的初始建置可透過新的資料 migration 實作；若來源需由使用者上傳後才存在，須將執行時機安排在上傳完成後，不讓部署 migration 依賴尚未上傳的檔案。沿用中央 migration ledger，執行前後依[資料庫部署規範](../../operations/research-databases.md)稽核。rollback 須明訂資料保留或還原方式，避免刪除後續人工維護結果。

## 五、程式如何讀取

優先使用 `App\Models\PlantCatalog\SiteSpecies`：

- `forSite($site)`：限制樣區；新研究不使用固定福山的 `fushan()` scope。
- `checklist()`：依 `code → spcode` 取得分類資料。
- `withChecklistTaxonomy()`：使用既有分類欄位別名；採用前確認是否符合頁面欄位需求。

需要特定研究物種清單時，以 `site + spcode` 連接 `species_research_links`，並同時限制 site 及 research_code。選單、後端驗證與資料顯示應共用相同範圍，避免跨樣區或跨研究混用。

## 六、哈盆溪目前的對照起點

目前來源為 `hapen_tree.fs2ha_splist`：

| 來源 | 目標／處理方式 |
| --- | --- |
| `spcode` | `site_species.spcode` 的來源 |
| `common_name_c` | `site_species.csp` 的來源 |
| `taxon_id` | 比對 `taiwan_checklist.taicol_taxon_id`，再取得唯一且有效的 `spcode_current`（空值時使用 spcode），作為 `site_species.code`；taxon ID 本身不可直接填入 code |
| `name_id` | 保留為來源名稱識別資訊，不直接當成 checklist spcode |
| `simple_name`、科屬等欄位 | 輔助核對及保留來源資訊，不直接更新共用 checklist |
| `fs2ha_base.spcode` | 與來源名錄交叉檢查實際調查物種及遺漏代碼 |

預定 site 為 `hapen`、研究代碼為 `tree`。完整 95 筆名錄是否全數納入研究，以及分類對照結果，仍須完成盤點確認。目前 CSV 上傳只寫入哈盆溪來源表，尚未自動新增 `site_species` 或 `species_research_links`。

### 2026-12-02 本機比對結果

以已匯入的 95 筆 `fs2ha_splist` 對照本機 `taiwan_checklist`，結果如下；正式主機須依當時名錄內容重新核對。

- 90 筆 taxon ID 對應唯一 checklist 列。
- 2 筆 taxon ID 對應多列，但各自收斂至唯一且確實存在的現行 code：LITHHA（三斗石櫟，t0054287）對應 4 列，現行 code 為 `306 007 06 2`；MAGNCO（烏心石，t0100565）對應 2 列，現行 code 為 `328 003 03 0`。
- 因此共 92 筆可透過 taxon ID 取得唯一現行 code；剩餘 3 筆無 taxon ID 匹配，不能宣稱全數完成對照。

| 來源代碼／中文名 | 來源 taxon_id | 本機 checklist 候選現行 code | 差異與待確認事項 |
| --- | --- | --- | --- |
| LITHBR／短尾葉石櫟 | t0054285 | `306 007 07 0` | 中文名對到兩列但同一現行 code；來源學名為 Lithocarpus brevicaudatus，checklist 為 Lithocarpus harlandii，taxon ID 為 t0058459。須確認分類處理差異。 |
| MACHZU／香楠 | t0102110 | `333 010 06 0` | 中文名唯一匹配；來源學名為 Machilus zuihoensis var. zuihoensis，checklist 為 Machilus zuihoensis，taxon ID 為 t0054369。須確認分類階層差異。 |
| PHOTBE／臺灣老葉兒樹 | t0059094 | `407 018 01 1` | 中文名精確匹配為零；以「老葉」搜尋找到「台灣老葉兒樹」。來源學名 Photinia beauverdiana，checklist 為 Pourthiaea beauverdiana，且 taicol_taxon_id 為 NULL。須確認屬名及名稱對照。 |

以上 3 個 code 僅為依本機資料找到的候選，尚未確認或寫入共用名錄；不得自動以名稱候選補足後當作 taxon ID 全數匹配。

## 七、完成檢查

- 來源物種總數能與新增、既有、略過及未解決項目核對，並記錄完整清單。
- `(site, spcode)` 與 `(site, spcode, research_code)` 無重複，研究連結沒有缺少對應樣區物種。
- 已完成對照的 `code` 均存在於 checklist；NULL、無效代碼與分類衝突有明確處理結果。
- 調查資料中的已知物種可找到對應名錄；未知物種依研究規則保留處理。
- 實際選單、後端驗證、名稱顯示與下載取得相同研究範圍；其他樣區與研究未受影響。
- 研究 README 記錄資料來源、納入範圍、實作位置與尚待處理項目。

## 八、既有實作參考

- [共用表建立與福山舊資料搬移](../../../../database/migrations/2026_08_27_000003_create_site_species_in_plant_catalog.php)：從 `fs_base.spinfo` 及舊研究關聯匯入，建立唯一鍵與外鍵。
- [南仁山樣區名錄匯入](../../../../database/migrations/2026_08_27_000007_import_nanjenshan_site_species.php)：驗證 tai2_spcode、排除未知代碼。
- [南仁山小苗研究連結](../../../../database/migrations/2026_08_27_000008_add_nanjenshan_seedling_research_links.php)：使用樣區名錄建立研究關聯。
- [壽山每木名錄與研究連結](../../../../database/migrations/2026_08_28_000003_import_shoushan_tree_site_species.php)：依實際調查物種限制來源並在 transaction 寫入兩表。
- [樣區物種 Model](../../../../app/Models/PlantCatalog/SiteSpecies.php)。
- [福山物種同步服務](../../../../app/Services/PlantCatalog/FushanResearchSpeciesSyncService.php)：參考分類候選判讀及未解決清單；其來源與重建範圍限福山。
