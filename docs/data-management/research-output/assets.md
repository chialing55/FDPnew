# 研究成果暫存檔案流程

> 分類：資料管理系統／研究成果輸出

本文件說明福山種子雨與小苗研究成果共用的圖表暫存機制；適用於產生 PNG 或 PDF 的成果頁面。各研究項目的成果內容與快取規則見各自的研究成果文件，頁面版型見[研究成果頁面規範](../interface-specs/research-output.md)。

## 現行流程

1. Controller 使用 `ManagesResearchOutputAssets`，實作位於 `app/Http/Controllers/Concerns/ManagesResearchOutputAssets.php`。
2. 圖檔產生於 `sys_get_temp_dir()` 下各成果專用的暫存目錄，不放在公開儲存路徑。
3. 以 token 為索引，將檔案紀錄存入 Session；種子雨使用 `seeds_research_output_assets_` 前綴，小苗使用 `seedling_research_output_assets_` 前綴。
4. PNG 預覽由 `inlineResearchOutputImage()` 轉成 Base64 資料網址；PDF 連結使用各研究路由下的 `/research-output/asset/{token}.{extension}`。資產路由同時允許 PNG 與 PDF。
5. 資產路由透過 `researchOutputAssetFromSession()` 查找目前 Session 的 token，確認副檔名相符且檔案存在後，以 inline 回應提供檔案；找不到時回傳 404。
6. 清除端點呼叫 `forgetResearchOutputSessionAssets()`：依允許的暫存路徑前綴刪除已登記檔案、清除所在目錄的檔案並嘗試移除目錄，再移除對應 HTML 快取、資產 Session 鍵及指定的其他 Session 鍵。

允許的路徑前綴用於刪除暫存檔案時的檢查；資產讀取則依 Session 登記紀錄查找檔案。

## 新增成果頁面

1. 新增資產路由，使用 `whereIn('extension', ['png', 'pdf'])` 限制副檔名，並沿用研究工作區的權限設定。
2. 在 Controller 的資產端點呼叫 `researchOutputAssetFromSession($request, $token, $extension, $assetPrefix)`。
3. 定義該頁專用的暫存路徑前綴，並在符合前綴的目錄內產生檔案。
4. 用 `researchOutputAssetRecord()` 建立包含 `path`、`extension`、`mime`、`download` 的紀錄，以 token 為索引存入該頁的資產 Session。
5. 預覽圖片使用 `inlineResearchOutputImage()`，PDF 連結使用資產路由。
6. 以 `forgetResearchOutputSessionAssets()` 清除該頁的 HTML 快取與資產 Session，並傳入允許刪除的暫存路徑前綴。

## 共用方法

| 方法 | 用途 |
| --- | --- |
| `researchOutputAssetRecord($path, $extension, $download)` | 建立標準資產紀錄；`download` 為回應使用的檔名 |
| `inlineResearchOutputImage($path)` | 將圖片轉成 `data:image/...;base64` 預覽網址；檔案不存在時回傳 null |
| `researchOutputAssetFromSession($request, $token, $extension, $assetPrefix)` | 透過目前 Session 提供已登記的檔案 |
| `cachedResearchOutputHtmlHasAssets($request, $html, $assetPrefix)` | 檢查快取 HTML 中資產路由連結所指的檔案是否仍有效；不檢查內嵌圖片 |
| `forgetResearchOutputSessionAssets(...)` | 清除指定前綴的暫存檔案、HTML 快取與 Session 紀錄 |
