# 每木新增植株公版

> 文件維護日期：2026-12-04

新增區為每木輸入公版的選配元件，沿用既有 Handsontable、儲存回饋、session 與未儲存保護，不另加套件。哈盆溪已接入；福山、GEO-TREES 等舊頁面尚未改接，不影響原有流程。

## 共用介面

在 `<x-tree-entry.input>` 的 `recruit` slot 放入：

```blade
<x-tree-entry.recruit grid-id="new-plants" main-grid-id="main-plants"
    :ready="$recruitReady" open-method="openRecruit"
    button-label="新增植株" title="新增植株" save-label="儲存新增植株"
    unavailable-message="請先完成資料準備">
    <ul><li>本研究的新增規則。</li></ul>
</x-tree-entry.recruit>
```

`gridId` 與 `mainGridId` 必填且頁面內唯一；其餘屬性可省略。按鈕使用福山每木的金褐色樣式，預設收合，上下皆可儲存。說明為可選 slot，無內容不產生空說明框。未備妥時只顯示 `unavailableMessage`，公版不假設原因一定是 migration。

研究頁須載入 `tree-entry.css`、`data-entry-grid.js`、`tree-entry-grid.js` 與 `tree-entry-input.js`，並沿用工作項目版型提供的 Handsontable、session、guard 及導覽資源；不另複製一份 JavaScript。

## 後端接入

1. `openMethod` 預設 `openRecruit`。研究後端自行檢查權限、工作單位與準備狀態，派送 `tree-entry-recruit-data`。
2. Payload 提供 `containerId`、`mainGridId`、`records`、`columns`、`saveMethod` 與 `saveGuardGridIds: [mainGridId]`。欄位、空列、預設值及物種選項由研究產生；收到事件才展開及掛載。
3. 儲存沿用 `DataEntryGrid`。研究 endpoint 必須重新驗證，不信任瀏覽器的唯讀欄；以 `data-entry-save-result` 回傳 `containerId`、`ok`、`message`、`errors`，成功另附權威 `rows` 清空新增表，並更新主表。
4. 主表與新增表的未存修改及儲存中狀態互相保護，新增草稿阻擋收合及工作單位切換；離站沿用共用提示。失敗不得重掛空表而遺失草稿。
5. 主表可傳 `newRecordStatus` 辨識新株呈現：Status 唯讀、縮水灰底空白、特殊修改換為 X 刪除。刪除方法可用主表 payload 的 `recruitDeleteMethod` 指定，預設 `deleteRecruit`，參數為 `stemid, version`。前端先確認兩表無草稿與無儲存中，再詢問確認。研究後端必須重查權限、位置、新株身分、版本與主分枝關係，不因 UI 顯示 X 就放行。

## 留在研究設定的項目

- 位置欄位、樣方／小區範圍、是否預填及可否跨小區。
- 空白列數、tag 編碼、分枝與主幹規則。
- Status 新株標記、來源及歷史欄位如何保存。
- DBH、POM、Code、日期及必填驗證。
- 物種來源、是否接受名錄外名稱，以及名錄維護方式。
- 同批交易方式、重號檢查、刪除限制與另一份輸入的獨立性。

哈盆溪使用 10 列、sqx／sqy 留空且限 1、2、status=-9，這些不視為所有每木的固定規則。實際研究規格見各研究 `data-entry.md`；公版主流程見[每木輸入介面](shared-entry-interface.md)。
