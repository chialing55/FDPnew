# 雙次資料輸入與比對共用規格

> 文件維護日期：2026-12-09

本規格適用於採「第一次輸入、第二次輸入、資料比對」流程的研究工作項目，不限樣區。各工作項目的配對識別、完成條件、排除資料及比對欄位，由該工作項目的資料輸入文件補充。

## 目的

同一份原始調查紀錄由兩次作業分別輸入。兩次輸入彼此獨立，輸入者不應參考或複製另一份結果；系統再比對兩份工作資料，以找出漏輸、配對失敗及欄位差異。

## 共通流程

1. 準備內容與排序一致的第一次、第二次輸入工作資料。
2. 兩次輸入分別依原始紀錄完成並儲存。
3. 系統依工作項目規則確認兩份資料已達可比對條件。
4. 依個體或紀錄的唯一識別配對兩份資料。
5. 列出只存在於其中一份的紀錄，以及兩份皆存在但指定欄位不同的紀錄。
6. 輸入者回到對應的第一次或第二次輸入頁，依原始紀錄修正並儲存。
7. 重新執行比對，直到沒有差異。
8. 通知資料管理員進行該工作項目的核准、資料匯入大表或後續資料處理。

## 共通判定原則

- 比對前須確認兩份工作資料均已建立，且屬於同一調查批次或 census。
- 「完成輸入」的判定依工作項目而異，例如調查日期或 Status 不得留白。
- 配對使用穩定且唯一的紀錄識別；顯示名稱或資料列順序不得作為唯一配對依據。
- 系統管理欄位原則上不參與業務資料比對，例如流水號、建立時間、更新時間及操作者欄位。
- 數值、文字、日期或結構化資料如需正規化，規則須由工作項目明確定義，避免將格式差異誤判為內容差異。
- 比對頁只顯示差異，不自動選擇正確值，也不直接修改任一份輸入資料。
- 修正必須回到相應的輸入頁進行，並以原始調查紀錄為判讀依據。
- 「兩次資料相符」只表示雙次輸入檢查完成，不代表資料已核准、匯入正式資料表或可對外發布。

## 工作項目差異

| 工作項目 | 配對識別 | 可比對條件與排除資料 | 專屬比對內容 |
| --- | --- | --- | --- |
| 福山小苗 | 小苗 Tag，並依該工作項目的環境、個體及萌蘗資料結構處理 | 工作表屬於相同調查年月／census；兩次已存日期均不得缺漏，缺漏時通知並停止比對；環境排除 042 | 環境資料、個體、萌蘗及調查欄位 |
| 福山死亡率 | `stemid` | `record1`、`record2` 存在且有資料，兩次 Status 均無空白 | 兩表共有的業務欄位；系統管理欄位不比對 |
| 福山 GEO-TREES | `stemid` | 比對 `show = 1`，排除輸入頁鎖定的 `M`、`--` stem | 日期、Status、Code、DBH、POM、Note、縮水確認及特殊更正 |
| 福山哈盆溪每木 | `stemid` | 兩份名單均已建立，比對 `show = 1`，不套用 M／--；任一次日期未填時通知並停止比對 | 日期、Status、Code、DBH、POM、Note、縮水確認及 alternote JSON |

每木 adapter 與研究差異見[每木資料比對公版](tree/comparison.md)。

新增採雙次輸入的工作項目時，應在該項目的資料輸入文件記錄配對識別、可比對條件、排除資料、比對欄位及比對完成後的下一步，並連結本共用規格。


## 跨工作項目比對核心

`App\Support\DataComparison\EntryComparator::compare(firstRows, secondRows, definition, additionalColumns = null)` 是共用唯讀核心。福山小苗直接接入；哈盆溪及 GEO-TREES 透過每木 `TreeEntryComparator` adapter 接入同一核心，不再各自實作配對與逐欄比較。

設定集中於 `config/data-comparison.php`；每木的研究比較欄位仍由 `config/tree-entry.php` 提供。各研究負責查詢資料、核對調查批次、篩選適用資料及權限，逐欄比對不操作資料庫；日期前置檢查接收研究已限定範圍的 query builder，僅作唯讀存在性查詢，不推測研究排除規則。

| definition 設定 | 用途 |
| --- | --- |
| `keyFields` | 配對欄位，可為單欄或複合鍵；鍵值保留文字與前導零，複合鍵逐欄編碼，避免串接碰撞 |
| `compareColumns` | 「實際欄位 => 顯示名稱」，只有指定欄位參與比較 |
| `displayColumns` | 結果的位置／識別欄位，每欄指定 label、fields；多欄座標可用 format=coordinates |
| `sortFields` | 指定排序欄位及 number／text 型別 |
| `requiredFields` | 該筆已輸入的判定欄位；NULL、空字串、0000-00-00 視為缺漏 |
| `normalization` | 預設 standard；需要保留既有 PHP 寬鬆比較時明確指定 legacy-loose |

- 所有接入公版的比對，均先由 `EntryComparator::assertQueryDatesComplete()` 以唯讀查詢檢查兩次參與比對資料的日期。NULL、空字串（含純空白）、0000-00-00 均視為缺日期；任一次缺漏即停止，直接在「比對結果」卡片顯示「第○次輸入未完成（日期有缺），請檢查。」，不彈出視窗、不產生差異表或匯出連結。研究先套用既有排除條件；多類資料可一次傳入檢查，兩次皆缺時合併通知。各 adapter 在載入完整比較欄位前執行查詢前置檢查；小苗及哈盆溪以 exists 找到缺日期即停止，GEO-TREES 只分批讀取缺日期候選 stemid，確認 M／-- 排除後即停止。`compare()` 仍以 assertDatesComplete 再檢查已載入陣列，避免前置檢查後資料被改動；未設定 requiredFields 也不略過日期檢查。
- 日期通過後才取兩份資料的聯集，單邊存在仍列為缺資料；requiredFields 另供研究補充其他必要欄位。未完成訊息、停止及舊結果清除由各 Livewire adapter 處理，不保存「已完成」旗標。
- 配對鍵空白或同一側重複時明確列出錯誤，不跳過或以最後一筆覆蓋；重複鍵須先修正，才比較其餘欄位。eligible 是有效配對鍵聯集筆數，不是差異項數，缺鍵列另列錯誤。
- standard 將 NULL 視為空字串、文字去除首尾空白、數值正規化至六位小數，JSON 遞迴排序物件鍵，但保留物件／陣列、值型態及陣列順序。legacy-loose 沿用 PHP `==`，不額外 trim 比較文字或重排 JSON。
- `additionalColumns(referenceRow)` 是研究提供的選用 callback，回傳本筆額外比較欄位；例如每木新增植株的位置與種類。核心不自行判斷 status 或新舊植株。
- 回傳 eligible 與 differences；每項差異含設定的顯示欄位，以及 field、first、second、message。欄位不合顯示兩次值；缺漏或重號先顯示原因。

## 共用結果頁元件

`resources/views/components/data-entry/comparison.blade.php`（`x-data-entry.comparison`）由小苗、哈盆溪及 GEO-TREES 共用。舊 `x-tree-entry.comparison` 僅保留相容轉接。

- 頁面須走研究 layout 的 workspace slot，外層使用 workspace-content-page--centered，不再混用舊 right／text_outbox，以免同一元件因外層收合而產生不同寬度。初始畫面、未完成及無差異結果使用 narrow 外框（最大 900px）；有差異表格時整個標題、note 及卡片一起改為 standard（最大 1100px）。寬度由共用元件依是否顯示表格決定，不依研究或文字長度收合。
- 依表格顯示狀態選擇 narrow／standard 外框，使用共用頁首、卡片外 note、比對操作及結果卡片；元件不查資料、不修改輸入、不綁定研究欄名。
- 參數為 title、statusNote、comparisonError、hasCompared、eligible、differenceCount、displayColumns、rows、page、lastPage；summary slot 可顯示研究摘要，actions slot 可放額外研究操作，Excel 按鈕由公版固定產生。
- 結果表先依 displayColumns 顯示位置／識別，接著顯示「項目、第一次輸入、第二次輸入、結果」；長文字與 JSON 換行，所有值經 Blade escaping；表格保留 900px 最小寬度，窄螢幕由 wrapper 水平捲動，避免逐字擠壓。
- Livewire adapter 提供 compare、previousPage、nextPage、downloadExcel；全部差異存在目前 session 的專屬鍵，每頁 100 項。重新執行先移除舊結果；查詢失敗、缺表或結果失效不得顯示舊相符訊息。沒有可比對資料時明確提示，不顯示相符。
- adapter 的結果鍵、頁數、摘要與 rows 使用 Locked，進頁與各 action 都重查研究 scope。前端停用比對／翻頁中的重複操作。

福山舊每木、死亡率與壽山等尚未遷移的頁面仍保留既有程式；本元件可供後續接入，不代表已改動其完成註記或研究流程。

## 共用 Excel 匯出

- 公版結果卡片固定提供「下載比對結果 Excel」，小苗、哈盆溪每木及 GEO-TREES 都使用 `DownloadsComparisonExcel` trait 與 `ComparisonExcelExporter`。研究只設定 COMPARISON_EXPORT 的檔名前綴及 displayColumns 設定位置，不各自實作匯出邏輯。
- 檔案為真正的 `.xlsx`，沿用專案 `SimpleXlsx`，不新增套件。欄位順序與畫面一致：研究的顯示欄位，接著是項目、第一次輸入、第二次輸入、結果。座標合併格式與畫面一致，Tag／stemid、前導零及所有值均為文字儲存格，公式樣式的內容也不執行為公式。
- 下載完整 session 快照的所有差異，不限目前頁，也不重新查詢研究表；資料修改後須重新比對，才會產生更新的 Excel。全部相符時匯出明確的相符結果；沒有可比對資料時明確註記，不產生看似相符的空表。
- downloadExcel 每次重查研究 scope，並確認 hasCompared、comparisonError 及 session 快照有效。尚未比對、日期不完整、失敗或快照過期均不下載，直接在結果卡片提示重新比對。下載過程停用比對與翻頁等重複操作，不寫入研究資料。
- 比對結果統一提供 Excel，不提供 PDF；小苗原有比對 PDF 按鈕、route、Controller action 及 Blade 已移除。紀錄紙 PDF 不在此次移除範圍。比對快照匯出屬於比對作業，使用原比對 scope，不套正式研究資料下載頁的開關。
