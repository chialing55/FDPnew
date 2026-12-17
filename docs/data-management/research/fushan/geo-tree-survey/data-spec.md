# GEO-TREES 資料說明

> 文件維護日期：2026-12-17

本文件說明 GEO-TREES 的來源資料、雙次輸入工作表、識別鍵、欄位代碼及目前資料產製狀態。操作方式見[資料輸入](data-entry.md)，來源建立方式見[`census5_part` 產生方式](census5-part.md)。

各資料表實際結構、鍵值、空值與預設值見[資料字典](data-dictionary.md)。

## 一、調查範圍

- 本工作項目處理福山第五次每木調查中符合 GEO-TREES 條件的 stem。
- 調查依 20×20 樣方及其 5×5 子樣區分區輸入。
- `stemid` 是每一列的穩定識別鍵，由背景資料的植株與枝幹資訊對應。
- 第一次、第二次輸入獨立進行，再比較日期、Status、Code、DBH、POM、Note、縮水及特殊修改。

## 二、來源資料 `census5_part`

`census5_part` 是本次 GEO-TREES 工作名單及前次背景資料來源，主要包含：

- qx、qy、sqx、sqy 樣區座標。
- tag、branch／b、stemid。
- 物種中文名 `csp`。
- 前次 DBH、POM、死亡狀態及其他每木背景欄位。

一般輸入不能直接改寫背景欄位；錯誤須使用特殊修改記錄。來源篩選、同一 qx 的完整樣區及不輸出條件見[`census5_part` 產生方式](census5-part.md)。

## 三、雙次輸入工作表

| 頁面 | 資料表 | 主鍵 |
| --- | --- | --- |
| 第一次輸入 | `record1` | `stemid` |
| 第二次輸入 | `record2` | `stemid` |

兩表由相同的 `census5_part` 背景資料建立。調查員填寫 Date、Status、Code、DBH、POM、Note、縮水確認及特殊修改；背景欄位保持唯讀。

日期留白或 `0000-00-00` 代表尚未輸入。標記為 `M` 或 `--` 的鎖定列不接受一般調查輸入，也不參與一般比對。

## 四、Status

| Status | 意義 | DBH／Code |
| --- | --- | --- |
| 空白 | 存活 | DBH 不可為 0，可依規則填 Code |
| `0` | 死亡 | DBH 為 0，Code 留白 |
| `-1` | 未找到 | DBH 為 0，Code 留白 |
| `-2` | DBH 小於 1 cm，退出本次樣本 | DBH 為 0，Code 留白 |
| `-3` | 分枝死亡 | DBH 為 0，Code 留白 |

## 五、Code、DBH 與 POM

- Code 可使用 `C`、`I`、`P`、`R` 的合法組合，依固定順序保存，不得重複。
- `R` 只用於分枝；新增資料不可使用 `C`。
- `C` 表示量測位置改變，POM 必須不同於前次資料且 Note 必填。
- 存活 stem 的 DBH 至少為 1；DBH 小於前次資料時須勾選縮水確認或符合 Code `C` 規則。
- POM 必須是有限數值；Status 有值時不可同時填 Code。

## 六、特殊修改

特殊修改可記錄 qx、qy、sqx、sqy、Tag、branch、物種、原 POM 或其他背景更正，內容以 JSON 保存於 `alternote`。

- 修改 Tag 或 branch 後的新 stemid 不可重複。
- 物種必須來自福山適用的植物名錄。
- 特殊修改只記錄需更正內容，不直接覆蓋本次一般輸入欄位。
- 更新者與更新時間須一併保存。

## 七、比對與資料產製狀態

比對以 stemid 配對 `record1`、`record2`，只比較調查員輸入的業務欄位；兩表背景資料都來自同一份 `census5_part`。

目前系統已完成來源資料、雙次輸入、驗證與比對，但正式資料核准、產製及回寫福山每木的完整流程尚未完成。因此：

- `record1／record2` 仍是工作資料，不應宣稱為已核准正式資料。
- 資料下載前須明確界定比對完成條件與輸出來源。
- 後續正式資料表或回寫方式確定後，須同步更新本文件、資料處理及資料下載說明。

## 八、資料完整性

- census5_part、record1、record2 的 stemid 必須唯一且能相互對應。
- 兩次輸入的背景欄位不可由一般輸入任意改變。
- qx／qy、sqx／sqy、Status、Code、DBH、POM 與特殊修改須通過[資料輸入驗證](data-entry-validation.md)。
- 比對相符只代表雙次輸入一致，不代表正式核准或已回寫福山每木。

## 九、相關文件

- [相關文件](related-documents.md)：紀錄紙、資料來源及排除條件。
- [`census5_part` 產生方式](census5-part.md)：來源資料的產製與查核。
- [資料輸入](data-entry.md)：雙次輸入、欄位與比對。
- [資料處理](data-processing.md)：目前功能及待完成的正式資料流程。
- [資料檢視](data-viewer.md)與[資料下載](data-download.md)：目前可查閱及輸出的資料範圍。
