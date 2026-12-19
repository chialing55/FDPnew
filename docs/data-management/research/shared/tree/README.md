# 每木共用規格

> 文件維護日期：2026-12-04

記錄可跨福山、哈盆溪、壽山或未來樣區使用的每木輸入與驗證設計。各樣區的牌號、範圍、狀態例外與資料表仍寫在各自工作項目。

- [公版每木輸入介面](shared-entry-interface.md)
- [每木新增植株公版](recruit.md)
- [每木資料輸入與驗證規格](validation.md)
- [每木資料比對公版](comparison.md)
- [每木調查紀錄紙共用格式](record-paper.md)（以福山版為基準，各區可微調，包含 GEO-TREES）

## 待辦事項

- [ ] 確認 `resources/views/components/tree-entry/comparison.blade.php`（`<x-tree-entry.comparison>`）是否已棄用：目前沒有頁面使用，GEO-TREES、哈盆溪已改用 `<x-data-entry.comparison>`；確認後刪除元件並更新[資料比對](comparison.md)。
