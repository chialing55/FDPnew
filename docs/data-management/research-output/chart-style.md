# 研究成果圖表樣式

> 分類：資料管理系統／研究成果輸出

本文件記錄福山種子雨與小苗研究成果目前使用的 R 圖表尺寸與文字縮放設定。Base R 的 `cex` 為相對縮放值，未指定時通常為 `1.0`；設定 `par(cex = ...)` 後，後續文字亦受該基準值影響。下表列的是程式設定值，不是固定字級。

## 共用設定

新增圖表沿用 `resources/scripts/research_chart_style.R` 的樣式與尺寸；參數讀取、樣式載入及字型初始化等共用方法位於 `resources/scripts/research_chart_runtime.R`。

| 項目 | 設定值 |
| --- | ---: |
| 基準文字 | 0.9 |
| 座標軸刻度文字 | 0.9 |
| 座標軸標題 | 0.9 |
| 分圖標記，例如 `(a)` | 0.9 |
| 靠左分圖標記的水平位置 | 0.06 NDC |
| 物種名稱 | 0.72 |
| 密集排列的物種名稱 | 0.58 |
| 密集圖表的刻度文字 | 0.78 |
| 密集圖表的座標軸標題 | 0.78 |
| 圖例文字 | 0.78 |
| 多分圖的刻度文字 | 0.9 |
| 多分圖的外側座標軸標題 | 0.9 |
| 多分圖的物種標題 | 0.9 |

## 輸出尺寸

| 圖表 | PDF 尺寸 | PNG 尺寸 |
| --- | --- | --- |
| 種子雨植物組成 | 5.9 x 8 in | 1770 x 2400 px, 300 dpi |
| 種子雨物候 | 5.9 x 4 in | 1770 x 1200 px, 300 dpi |
| 種子雨空間分布 | 5.9 x 8 in | 1770 x 2400 px, 300 dpi |
| 種子雨各物種收集網分布 | 5.9 x 8 in | 1770 x 2400 px, 300 dpi |
| 小苗植物組成（standard／focus-standard） | 8 x 6 in | 8 x 6 in, 180 dpi |
| 小苗植物組成（long） | 6 x 8 in | 6 x 8 in, 180 dpi |
| 小苗生長量頻度分布 | 8 x 動態高度 in | 8 x 動態高度 in, 180 dpi |

## 各圖表文字設定

| 圖表 | 基準 | X 軸刻度 | X 軸標題 | Y 軸刻度／物種 | Y 軸標題 | 分圖標記／標題 | 圖例 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| 種子雨植物組成 | 0.9 | 0.9 | 0.9 | 物種 0.72 | 無 | 0.9 | 無 |
| 種子雨物候 | 0.9 | 0.9 | 無 | 0.9 | 0.9 使用 `text()` | 無 | 0.78 |
| 種子雨空間分布 | 0.9 | 0.9 | 0.9 | 0.9 | 0.9 | 0.9, 靠左，水平位置為 0.06 NDC | 無 |
| 種子雨各物種收集網分布 | 0.9 | 密集刻度 0.78 | 密集軸標題 0.78 | 密集物種 0.58 | 無 | 無 | 0.78 |
| 小苗植物組成（standard） | 0.9 | 0.9 | 0.9 | 物種 0.72 | 無 | 0.9 | 0.78 |
| 小苗植物組成（focus／long） | 0.9 | 0.9 | 0.9 僅主圖 | 物種 0.72 | 無 | 0.9 有標記時 | 0.78 |
| 小苗生長量頻度分布 | 0.9 | 0.9 | 0.9 外側標題 | 0.9 | 0.9 外側標題 | 物種名稱 0.9 | 無 |

小苗生長量頻度分布圖的高度依分圖列數計算：8 列以上為 12 英吋，其餘為 `max(3.2, 列數 × 1.35 + 1.3)` 英吋。

## 使用注意事項

- 種子雨與小苗圖表均載入共用樣式。種子雨 PNG 解析度採共用的 300 dpi；小苗腳本另指定 180 dpi。小苗 long 版型實際使用寬 6 英吋、高 `portrait_height`（目前 8 英吋），未使用共用設定中的 `long_width`／`long_height`。
- 新增 R 圖表時，載入 `research_chart_runtime.R`，以 `research_arg_value()` 讀取參數、`research_load_style()` 載入樣式，再以 `research_setup_cjk_font()` 或 `research_setup_msjh_font()` 初始化字型。共用樣式檔的值優先於腳本傳入的預設值。
- 種子雨空間分布圖使用 `panel_label_ndc_x = 0.06`，讓 `(a)`、`(b)` 靠近整張圖左側，與小苗植物組成圖的標記位置一致。NDC 為繪圖裝置的標準化座標，範圍為 0 至 1；此值不是 `cex`。
- 密集的水平物種清單採 `species_name_dense = 0.58`；一般物種名稱採 `species_name = 0.72`。

## 新增圖表流程

新腳本沿用以下初始化流程；範例中的腳本名稱需替換為實際檔名：

```r
args <- commandArgs(trailingOnly = TRUE)
script_arg <- grep("^--file=", commandArgs(FALSE), value = TRUE)
script_path <- if (length(script_arg) > 0) sub("^--file=", "", script_arg[[1]]) else "resources/scripts/your_script.R"
source(file.path(dirname(normalizePath(script_path, mustWork = FALSE)), "research_chart_runtime.R"))

input_path <- research_arg_value(args, "input", required = TRUE)
pdf_path <- research_arg_value(args, "pdf", required = TRUE)
png_path <- research_arg_value(args, "png", required = TRUE)
font_path <- research_arg_value(args, "font", "")

research_load_style(
  "resources/scripts/your_script.R",
  list(cex = 0.9, axis = 0.9, axis_title = 0.9),
  list(portrait_width = 5.9, portrait_height = 8, png_res = 300)
)
research_require_packages(c("jsonlite", "showtext", "sysfonts"))
axis_text_family <- research_setup_cjk_font(font_path)
```

若腳本使用可選的微軟正黑體與 Times 字型路徑，改呼叫 `research_setup_msjh_font(font_path, times_path)`。`research_setup_cjk_font()` 則要求中文字型檔必須存在。
