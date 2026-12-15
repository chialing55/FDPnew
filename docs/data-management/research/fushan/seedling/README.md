# 福山｜小苗

> 文件維護日期：2026-12-15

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
4. [資料修改](data-modification.md)（限管理員，獨立技術文件）
   - [入口與載入範圍](data-modification.md#入口與載入範圍)
   - [特殊修改操作](data-modification.md#特殊修改操作)（record1 除 census／系統識別欄位外可編輯，只存回工作表並保留儲存驗證）
   - [基本資料與改編號](data-modification.md#基本資料與改編號)
   - [刪除流程](data-modification.md#刪除流程與軟刪除的兩種用途)
   - [個別編號修改的工作表界線](data-modification.md#個別編號修改的工作表界線)
5. [資料處理](data-processing.md)（限管理員）
   - [資料匯入大表](data-processing.md#資料匯入大表)
   - [匯入後備份與清空工作表](data-processing.md#匯入後備份與清空工作表)
6. [資料檢視](data-viewer.md)
7. [資料下載](data-download.md)（具有小苗工作項目權限者）
8. [研究成果](research-output.md)
   - [圖表計算說明](research-output-method.md)
9. [程式維護對照](technical-maintenance.md)
10. [資料修復紀錄](data-corrections.md)

## 系統範圍

- 一般使用者可使用相關文件、輸入注意事項、第一次輸入、第二次輸入、資料比對、資料檢視及研究成果。
- 資料修改、資料匯入大表、匯入後備份與清空工作表限管理員；資料下載開放給具有小苗工作項目權限的使用者。
- 第一次與第二次輸入使用獨立工作資料表；兩次輸入完成並比對相符後，才由管理員匯入正式資料表。
- 相關文件、資料檢視、資料下載及研究成果頁已套用共用工作項目版型；第一次／第二次輸入已使用新版共用表格與輸入版型；資料整理匯入頁整合檢查、問題轉特殊修改、備份、匯入、整併表重建及工作表清理，備份依 census 保留最近四次，命名仍沿用年月。

## 文件維護原則

- `data-spec.md` 記錄資料模型及長期資料定義。
- 使用者操作、欄位與判讀方式寫在對應頁籤文件。
- Route、Controller、Livewire、JavaScript、資料表與共用元件寫在[程式維護對照](technical-maintenance.md)。
- 後台輸入注意事項與 data-entry.md 同步維護，完整記錄各資料類型填法、Status／Recruit、量測特殊值、主幹補入與特殊修改規則。

## 待辦事項

已實作規格記於各單元文件；此處僅追蹤未完成事項。

- [ ] 人工瀏覽器回歸[資料修改](data-modification.md#畫面與資料編輯)的錯誤捲動定位、重新整理還原及舊草稿下載／捨棄畫面。
- [ ] 依[資料處理](data-processing.md)的階段紀錄及執行前備份，演練備份衝突或進度檔遺失時的人工復原。
- [ ] 盤點各資料表的欄位、型態、鍵值、關聯、空值、預設值與用途，補齊[資料說明](data-spec.md)的資料字典。
