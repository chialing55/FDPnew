# 福山｜種子雨

> 文件維護日期：2026-12-16

管理福山森林動態樣區種子雨的調查期次、每週分類資料、物種名錄、未知種類、正式資料檢視、下載與研究成果。主要資料庫為 `fs_seeds`，Laravel connection 為 `mysql2`；分類資訊另使用 `fs_base.spinfo` 與植物名錄服務。

## 文件目錄

1. [福山種子雨資料說明](data-spec.md)
   - 調查期次、工作資料與正式資料
   - 分類代碼、物種識別及 UNKNOWN
   - 資料表關係與輸入完成流程
2. [資料字典](data-dictionary.md)
3. [相關文件](related-documents.md)
   - [種子分類紀錄紙](related-documents.md#種子分類紀錄紙)
   - [種子樣本標籤紙](related-documents.md#種子樣本標籤紙)
   - [拍照用比例尺](related-documents.md#拍照用比例尺)
   - [調查與樣區文件](related-documents.md#調查與樣區文件)
   - [輸入資料檢查流程](related-documents.md#輸入資料檢查流程)
4. [資料輸入](data-entry.md)
   - [整體流程](data-entry.md#整體流程)
   - [輸入注意事項](data-entry.md#輸入注意事項)
   - [調查日期資料](data-entry.md#調查日期資料)
   - [調查日期與歸屬算法](survey-date-assignment.md)
   - [輸入欄位](data-entry.md#輸入欄位)
   - [類別與欄位驗證](data-entry.md#類別與欄位驗證)
   - [輸入完成與送審](data-entry.md#輸入完成與送審)
5. [資料送審與管理員審核](review-workflow.md)
   - [匯入正式大表技術說明](data-import.md)
6. [資料處理](data-processing.md)（限管理員）
   - [資料修改](data-processing.md#資料修改)
   - [UNKNOWN 資料整理](data-processing.md#unknown-資料整理)
   - [異動紀錄與回復限制](data-processing.md#異動紀錄與回復限制)
7. [資料檢視](data-viewer.md)
   - [物種名錄](data-viewer.md#物種名錄)
   - [單次 census 資料檢視](data-viewer.md#資料檢視)
   - [歷年資料檢視](data-viewer.md#歷年資料檢視)
   - [UNKNOWN](data-viewer.md#unknown)
8. [資料下載](data-download.md)（具有種子雨工作項目權限者）
9. [研究成果](research-output.md)
   - [圖表計算說明](research-output-method.md)
10. [程式維護對照](technical-maintenance.md)
11. 資料整理與修復紀錄
    - [2026 年 12 月資料整理](data-cleanup-2026-12.md)：舊物種表、`fruiting_ht`、略過期次狀態、調查日期歸屬
    - [Trap 042 排除與清理](trap-042-cleanup.md)：樣區沒有 Trap 042，自動補 `nothing` 均排除，既有資料以 migration 清除
    - [資料修復紀錄](data-corrections.md)：正式資料重複、多餘與缺漏 `nothing` 的查核、修復及待處理項目

## 系統範圍

- 所有種子雨頁面共用資料管理系統的 `workspace-content-page` 最外層；個別頁面的 narrow、standard、wide 或 table-width 內容寬度再由各介面規範決定。
- 一般使用者可查看相關文件、資料輸入流程、輸入注意事項、資料輸入、資料檢視及研究成果。
- 正式資料修改與 UNKNOWN 資料列修改限管理員；資料下載開放給具有種子雨工作項目權限的使用者。
- 每週調查資料先存入 `record1`；送審後鎖定該期資料，由管理員審核結案後才匯入 `fulldata` 並刪除該 census 工作資料。
- `dateinfo` 保存 census、實際收集日期、歸屬年月、period、調查人員與略過狀態。
- 物種名錄使用 `splist` 與植物名錄服務；無法確認的材料使用 UNKNOWN 流程，不應直接改成已知物種而不留下異動紀錄。

## 文件維護原則

- `data-spec.md` 記錄資料層級、表間關係與長期定義；`data-dictionary.md` 記錄各資料表實際結構。
- 後台輸入注意事項是實際操作規則的正式版本；文件中的規則為依程式整理的維護摘要，兩者不一致時應先核對程式再修正。
- Route、Controller、Livewire、JavaScript、Job、Service、資料表及 R 圖表程式寫在[程式維護對照](technical-maintenance.md)。
- 修改輸入驗證時，應同步核對一般輸入、正式資料修改及 UNKNOWN 資料修改。
- 修改研究成果公式、Code 範圍或排除條件時，須同步更新研究成果文件並使舊快取失效。

## 待辦事項

### 後續開發與規則確認

- [ ] 確認[資料字典](data-dictionary.md)標示待確認的項目：`fulldata.code` 的 7、8，`fulldata` 同組合多列 37 組，`splist.fruiting_ht` A／B 的定義。
- [ ] 新增種子雨「名錄管理」頁；功能範圍、欄位與操作權限於實作前確認。
- [ ] 物種資料整理：後續配合名錄管理，一併盤點物種名稱、代碼及種子雨設定資料。
- [ ] 名錄管理規劃一併盤點 UNKNOWN 的命名、照片、鑑定、改名及回填正式物種流程，確認與名錄管理的整合方式。
- [ ] 為正式資料修改補上可查閱的異動歷程、修改原因、完整修改前後內容及回復程序。此項指已結案的正式資料修改，不是已完成的送審審查事件紀錄。
