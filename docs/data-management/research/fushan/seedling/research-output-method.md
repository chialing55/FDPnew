# 福山小苗圖表計算說明

> 文件維護日期：2026-12-14

本文件記錄後台「研究成果 → 圖表計算說明」頁所採用的資料篩選、比較範圍與計算公式。後台頁面供一般使用者查閱，本文件供資料與程式維護時核對。

## 資料範圍

- 所有成果只讀取正式小苗資料，不使用第一次、第二次輸入工作表。
- 植物組成及存活與生長都從所選範圍的最新 census 往前計算最多 4 個相鄰調查間隔，再增加所選範圍最舊 census 至最新 census 的前後比較。
- 若選定範圍不足以形成 4 個相鄰間隔，只處理實際存在的比較；前後比較與相鄰比較相同時不重複產生。

## 植物組成

- 植物組成、存活率與生長統一排除萌蘗枝幹、空白物種、`UNK／UNKNOWN` 及 `spcode=UNKUNK`（含暫定種類）；判斷忽略大小寫及前後空白。
- 存活小苗：Recruit 為 `O` 或 `R`，Status 為 `A`。
- 新增小苗：Recruit 為 `R`，Status 為 `A`。
- 死亡小苗：Recruit 為 `O` 或 `R`，Status 為 `G`、`D` 或 `N`。
- 平均密度以存活小苗總數除以 324。
- 每個比較期間產生物種別數量表及水平長條圖，分別呈現存活舊苗、新增苗與死亡苗。

## 存活率

前一期及後一期的存活條件皆為 Recruit=O／R、Status=A；T／S 是 Recruit 代碼，不作為 Status 的存活條件。

只納入前一期存活小苗數 `N ≥ 10` 的物種。令 `S` 為同一批小苗在後一期仍存活的數量，`t` 為兩次調查的時間間隔（年）：

```text
年存活率 = (S / N) ^ (1 / t)
```

時間間隔優先使用兩次 census 的平均調查日期計算；日期不足時改用年、月差換算。

## 生長率

- 只使用前後兩期都存活，且兩期苗高皆大於 0、小於 999 的個體。
- 個體年生長量為 `(後一期苗高 − 前一期苗高) / t`，單位為 `cm/year`。
- 物種年生長率使用該物種有效個體年生長量的中位數，降低少數斷枝或極端負生長的影響。
- 每個物種至少有 10 筆有效年生長量時才繪製頻度分布圖。
- 頻度圖橫軸範圍為 -60 至 80 cm/year，每 5 cm 為一組；每張圖最多排列 16 個物種。

## 程式對照

- 摘要、篩選與公式：`SeedlingController::seedlingCompositionSummary()`、`seedlingSurvivalGrowthSummary()`、`seedlingSurvivalGrowthRows()`。
- 比較範圍：`SeedlingController::seedlingSurvivalGrowthComparisons()`。
- 植物組成圖：`resources/scripts/seedling_composition.R`。
- 生長量頻度圖：`resources/scripts/seedling_growth_histograms.R`。
