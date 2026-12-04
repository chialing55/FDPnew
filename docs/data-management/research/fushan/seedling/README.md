# 福山｜小苗

> 文件維護日期：2026-12-02

管理福山小苗樣區、個體、萌蘗枝幹、環境資料及每年 2 月、8 月的調查紀錄。主要資料庫為 `fs_seedling`，Laravel connection 為 `mysql3`。

## 文件目錄

1. [福山小苗資料說明](data-spec.md)
   - 調查範圍與資料層級
   - 正式資料表與工作資料表
   - 狀態、招募、萌蘗與特殊數值
2. [相關文件](related-documents.md)
   - [調查紀錄紙](related-documents.md#調查紀錄紙)
   - [新增小苗紀錄紙](related-documents.md#新增小苗紀錄紙)
   - [種子網分布圖](related-documents.md#種子網分布圖)
   - [輸入資料檢查流程](related-documents.md#輸入資料檢查流程)
3. [資料輸入](data-entry.md)
   - [整體流程](data-entry.md#整體流程)
   - [輸入注意事項](data-entry.md#輸入注意事項)
   - [第一次輸入與第二次輸入](data-entry.md#第一次輸入與第二次輸入)
   - [輸入欄位](data-entry.md#輸入欄位)
   - [資料比對](data-entry.md#資料比對)
4. [資料處理](data-processing.md)（限管理員）
   - [資料修改](data-processing.md#資料修改)
   - [資料匯入大表](data-processing.md#資料匯入大表)
   - [匯入後備份與清空工作表](data-processing.md#匯入後備份與清空工作表)
5. [資料檢視](data-viewer.md)
6. [資料下載](data-download.md)（具有小苗工作項目權限者）
7. [研究成果](research-output.md)
   - [圖表計算說明](research-output-method.md)
8. [程式維護對照](technical-maintenance.md)

## 系統範圍

- 一般使用者可使用相關文件、輸入注意事項、第一次輸入、第二次輸入、資料比對、資料檢視及研究成果。
- 資料修改、資料匯入大表、匯入後備份與清空工作表限管理員；資料下載開放給具有小苗工作項目權限的使用者。
- 第一次與第二次輸入使用獨立工作資料表；兩次輸入完成並比對相符後，才由管理員匯入正式資料表。
- 相關文件、資料檢視、資料下載及研究成果頁已套用共用工作項目版型；輸入與資料處理頁保留舊版結構，待後續逐頁遷移。

## 文件維護原則

- `data-spec.md` 記錄資料模型及長期資料定義。
- 使用者操作、欄位與判讀方式寫在對應頁籤文件。
- Route、Controller、Livewire、JavaScript、資料表與共用元件寫在[程式維護對照](technical-maintenance.md)。
- 後台輸入注意事項是現場操作規則的正式版本；本文件中的注意事項為簡易摘要。

## 待辦事項

小苗頁面更新目前暫緩；後續接續時依下列項目繼續處理。

- [ ] 將目前共用舊版 `createHandsontable()` 的資料輸入頁改接新版 `data-entry/handsontable` 元件，保留福山小苗專屬的環境、新苗、撿到環及特殊修改流程。
- [ ] 將資料修改頁的 `slrecord1`、individuals／stems 與 records 三種 Handsontable 改接新版共用元件；保留欄位差異、排序、正式資料更新、單筆刪除與全部刪除，並逐項回歸測試管理員權限、錯誤定位及未儲存內容保留。
- [ ] 將資料比對整理成跨工作項目共用元件。
- [ ] 補齊資料修改與資料匯入大表的備份、稽核及回復程序。
- [ ] 盤點各資料表的欄位、型態、鍵值、關聯、空值、預設值與用途，建立福山小苗資料字典。
- [ ] 以正式下載檔逐欄核對下載欄位、特殊值與軟刪除排除規則。
- [ ] 盤點工作資料表仍使用 MyISAM 的範圍及交易限制。
