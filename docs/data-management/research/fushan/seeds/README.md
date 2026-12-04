# 福山｜種子雨

> 文件維護日期：2026-12-02

管理福山森林動態樣區種子雨的調查期次、每週分類資料、物種名錄、未知種類、正式資料檢視、下載與研究成果。主要資料庫為 `fs_seeds`，Laravel connection 為 `mysql2`；分類資訊另使用 `fs_base.spinfo` 與植物名錄服務。

## 文件目錄

1. [福山種子雨資料說明](data-spec.md)
   - 調查期次、工作資料與正式資料
   - 分類代碼、物種識別及 UNKNOWN
   - 資料表關係與輸入完成流程
2. [相關文件](related-documents.md)
   - [種子分類紀錄紙](related-documents.md#種子分類紀錄紙)
   - [種子樣本標籤紙](related-documents.md#種子樣本標籤紙)
   - [拍照用比例尺](related-documents.md#拍照用比例尺)
   - [調查與樣區文件](related-documents.md#調查與樣區文件)
   - [輸入資料檢查流程](related-documents.md#輸入資料檢查流程)
3. [資料輸入](data-entry.md)
   - [整體流程](data-entry.md#整體流程)
   - [輸入注意事項](data-entry.md#輸入注意事項)
   - [調查日期資料](data-entry.md#調查日期資料)
   - [輸入欄位](data-entry.md#輸入欄位)
   - [類別與欄位驗證](data-entry.md#類別與欄位驗證)
   - [輸入完成與送審](data-entry.md#輸入完成與送審)
4. [資料送審與管理員審核](review-workflow.md)
5. [資料處理](data-processing.md)（限管理員）
   - [資料修改](data-processing.md#資料修改)
   - [UNKNOWN 資料整理](data-processing.md#unknown-資料整理)
   - [異動紀錄與回復限制](data-processing.md#異動紀錄與回復限制)
6. [資料檢視](data-viewer.md)
   - [物種名錄](data-viewer.md#物種名錄)
   - [歷年資料檢視](data-viewer.md#歷年資料檢視)
   - [UNKNOWN](data-viewer.md#unknown)
7. [資料下載](data-download.md)（具有種子雨工作項目權限者）
8. [研究成果](research-output.md)
9. [程式維護對照](technical-maintenance.md)

## 系統範圍

- 所有種子雨頁面共用資料管理系統的 `workspace-content-page` 最外層；個別頁面的 narrow、standard、wide 或 table-width 內容寬度再由各介面規範決定。
- 一般使用者可查看相關文件、資料輸入流程、輸入注意事項、資料輸入、資料檢視及研究成果。
- 正式資料修改與 UNKNOWN 資料列修改限管理員；資料下載開放給具有種子雨工作項目權限的使用者。
- 每週調查資料先存入 `record1`；送審後鎖定該期資料，由管理員審核結案後才匯入 `fulldata` 並刪除該 census 工作資料。
- `dateinfo` 保存 census、實際收集日期、歸屬年月、period、調查人員與略過狀態。
- 物種名錄使用 `splist` 與植物名錄服務；無法確認的材料使用 UNKNOWN 流程，不應直接改成已知物種而不留下異動紀錄。

## 文件維護原則

- `data-spec.md` 記錄資料層級、表間關係與長期定義。
- 後台輸入注意事項是實際操作規則的正式版本；文件中的規則為依程式整理的維護摘要，兩者不一致時應先核對程式再修正。
- Route、Controller、Livewire、JavaScript、Job、Service、資料表及 R 圖表程式寫在[程式維護對照](technical-maintenance.md)。
- 修改輸入驗證時，應同步核對一般輸入、正式資料修改及 UNKNOWN 資料修改。
- 修改研究成果公式、Code 範圍或排除條件時，須同步更新研究成果文件並使舊快取失效。

## 待辦事項

- [ ] 盤點各資料表的欄位、型態、鍵值、關聯、空值、預設值與用途，建立種子雨資料字典。
- [ ] 增加可依單次 census 查閱的正式資料檢視，並與現有跨年度彙整檢視區分。
- [ ] 盤點 UNKNOWN 的命名、照片、鑑定、改名及回填正式物種流程。
- [ ] 為正式資料修改補上可查閱的異動歷程、修改原因、完整修改前後內容及回復程序。
- [ ] 在正式環境完成 `fruiting_ht` 欄位搬移 migration。
- [ ] 確認 `fs_seeds.splist.fruiting_ht` 非空筆數及 A／B 分布符合來源資料。
- [ ] 確認未對應的 6 個物種不需要加入目前的種子輸入名錄。
- [ ] 驗證種子輸入、資料檢查、研究統計及下載功能正常。
- [ ] 搜尋並確認正式程式已無 `FsBaseSeedsSpinfo` 或 `fs_base.seeds_spinfo` 的執行路徑。
- [ ] 完成正式環境備份與驗證後，再評估刪除 `fs_base.seeds_spinfo`。詳細步驟見 [`fs_base.seeds_spinfo` 淘汰待辦](spinfo-retirement.md)。
- [ ] 為研究成果新增獨立的圖表計算說明頁，並逐項核對公式、圖說、物種排除規則及 R 套件需求。
