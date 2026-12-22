// 產生《南仁山樹木健康 資料清理分類說明》Word 檔。
// 用法：node make_cleaning_doc.js <count_issues 輸出 JSON> <輸出 docx>
// 需要 npm 套件 docx（專案未安裝；可於其他目錄 npm install docx 後以 NODE_PATH 指向）。
// 部分數字（整株狀態推算、連續年數等）為 2026-12-22 分析結果，直接寫在程式中。
const fs = require('fs');
const { Document, Packer, Paragraph, TextRun, Table, TableRow, TableCell, WidthType, ShadingType,
  HeadingLevel, AlignmentType, LevelFormat, BorderStyle } = require('docx');

const C = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
const g = (site, per, item) => C[`${site}|${per}|${item}`] || 0;
// [Lan2026, NanI2026, Lan22-25, NanI22-25]
const q = (...items) => [['Lan', '2026'], ['NanI', '2026'], ['Lan', '2022-2025'], ['NanI', '2022-2025']]
  .map(([s, p]) => items.reduce((a, it) => a + g(s, p, it), 0));

const FONT = { ascii: 'Arial', hAnsi: 'Arial', eastAsia: 'Microsoft JhengHei' };
const run = (text, o = {}) => new TextRun({ text, font: FONT, size: o.size || 22, bold: o.bold, color: o.color });
const P = (text, o = {}) => new Paragraph({ children: Array.isArray(text) ? text : [run(text, o)], spacing: { after: 100 }, ...o.p });
const bullet = (text) => new Paragraph({ numbering: { reference: 'b', level: 0 }, children: [run(text)], spacing: { after: 60 } });
const H1 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun({ text: t, font: FONT })] });
const H2 = (t) => new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun({ text: t, font: FONT })] });

const border = { style: BorderStyle.SINGLE, size: 4, color: 'A6A6A6' };
const borders = { top: border, bottom: border, left: border, right: border };
function table(widths, header, rows) {
  const total = widths.reduce((a, b) => a + b, 0);
  const cell = (t, w, head, alignRight) => new TableCell({
    width: { size: w, type: WidthType.DXA }, borders,
    shading: head ? { type: ShadingType.CLEAR, fill: 'E7EEF5', color: 'auto' } : undefined,
    margins: { top: 50, bottom: 50, left: 80, right: 80 },
    children: String(t).split('\n').map(line => new Paragraph({
      alignment: alignRight ? AlignmentType.RIGHT : AlignmentType.LEFT,
      children: [run(line, { size: 18, bold: head })] })),
  });
  return new Table({
    width: { size: total, type: WidthType.DXA }, columnWidths: widths,
    rows: [new TableRow({ tableHeader: true, children: header.map((h, i) => cell(h, widths[i], true)) }),
      ...rows.map(r => new TableRow({ children: r.map((c, i) => cell(c, widths[i], false, typeof c === 'number')) }))],
  });
}
const W = [2300, 3330, 900, 900, 1000, 1000]; // 9430 total
const HEAD = ['項目', '處理規則／說明', 'Lan\n2026', 'NanI\n2026', 'Lan\n2022–25', 'NanI\n2022–25'];
const row = (a, b, n) => [a, b, ...n];

// 整株狀態推算（另行統計，單位：TAG）
const A_whole_toA = [3, 6, 11, 12];   // 列數
const A_whole_toD = [4, 3, 4, 1];     // TAG
const B_wholeA_allDM = [13, 15, 30, 28]; // TAG

const Arows = [
  row('1. 整株狀態：同 TAG 有存活分枝，整株卻非 A', '依手冊「分枝為 A 時整株必為 A」，整株改為 A（列數）', A_whole_toA),
  row('2. 整株狀態：分枝有 D，整株卻記 M（含「整株 M、分枝 D」）', '依手冊「整株為 M 時分枝只能為 M；有分枝可判定死亡，整株應為 D」，整株改為 D（TAG 數）', A_whole_toD),
  row('3. 整株 M、分枝 D，且該分枝前後年皆為 M', '判定為分枝誤記，分枝改為 M', q('A3 整株M分枝D：前後年分枝為M→分枝改M')),
  row('4. D/M 未帶次數', '依前後年度補上次數（已確認要補）', q('A1 whole未帶編號', 'A1 branch未帶編號')),
  row('5. D/M 次數與歷年記錄不連續', '依歷年記錄重新計算。D、M 共用計數，依手冊以去年的數字 +1（例：D1 消失記 M2）', q('A1 whole編號與重算不符', 'A1 branch編號與重算不符')),
  row('6. 2026 年分枝已記到第 3 次以上', 'D3／M3 之後退出清冊（已確認），2027 記錄紙不列入。筆數以重算後次數估計', q('A1 2026分枝已達第3次以上(2027不列入)')),
  row('7. 復活（前一年 D/M，今年 A）', '視為前一年調查失誤：前一年改為 A，觀察值以今年資料補值，並於備註註明（已確認，與 xlsx 整理規則相同）。2026 年的筆數會修改 2025 年資料', q('B7 復活(D/M→A)')),
  row('8. 非存活分枝的觀察欄填 0、NA、- 或空白', 'D、M 分枝不做枝幹觀察，統一為空值', q('A4 非存活分枝觀察欄以0/NA/-填寫→null')),
  row('9. 主軸形態 B/U、小寫代碼', '小寫統一為大寫；B/U 是否統一為 U/B 待確認後套用（見第五節）', q('A5 主軸形態B/U→U/B', 'A5 代碼小寫→大寫')),
  row('10. 纏繞植物組合代碼', '先保留原順序，不重新排序（受影響筆數）', q('A5 纏繞植物組合代碼(順序待確認)')),
  row('11. U 的斷點距離', '暫定統一記 N（KJC 定稿為 0，列入日後手冊修正事項）；表中為記 0、需改為 N 的筆數', q('A6 U斷點記0(待確認0或N)')),
  row('12. S 的斷點記 0', '0 即無斷折，改為 N（已確認）', q('A6 S斷點記0→N(待確認)')),
  row('13. 2022–2024 真菌記百分比', '轉為有無：大於 0 記 1（已確認）', q('A8 真菌百分比→有無')),
  row('14. 2022 樹冠被藤覆蓋度', '2022 年未調查，改為空值；NanI 2022 該欄實為舊備註（Note2019），移至備註', q('A10 2022樹冠被藤覆蓋度未調查→null')),
  row('15. 狀態碼字母錯誤，可由同列狀態推定', '例：整株 N5、分枝 M5 → 整株 M5', q('R1 狀態碼字母錯誤，可由同列狀態推定')),
  row('16. 真菌／昆蟲有無記 10（2025 年起）', '改為 1，備註註明原值', q('R2 有無欄記10→1')),
  row('17. 纏繞植物類別記數字，且覆蓋度為 0', '改為 N', q('R3 纏繞類別記數字且覆蓋度0→N')),
  row('18. 數值欄記成非數值（例：偏斜記 N）', '列出前一年的值作為建議值，確認後套用', q('R4 數值欄非數值，以前一年值為建議')),
  row('19. 座標與其他年度不同', '依多數年度的座標修正（Lan 2023 年 Y1 = 32、34 兩排 X1 少 1 等）', q('R5 座標與其他年度不同→依多數年度')),
  row('20. 樹種名稱亂碼', '原始檔已缺字，依植物名錄修正（白?桕 → 白桕）', q('R6 樹種名稱亂碼→依植物名錄')),
];
const Brows = [
  row('1. 分枝全為 D/M，整株卻記 A', '手冊允許「仍有 DBH 不足 1 cm 的活分枝」時記 A，但須於備註說明；目前備註皆未註明。同一 TAG 連續 2 年以上如此者：Lan 30 株中 9 株、NanI 27 株中 11 株（TAG 數）', B_wholeA_allDM),
  row('2. 狀態碼不合規', '例：0、空白', q('B1 整株狀態碼不合規', 'B1 分枝狀態碼不合規')),
  row('3. 主軸形態代碼不合規或未定義組合', '例：3、13、A、N、S->B、P/S、P/B', q('B1 主軸形態代碼不合規/未定義組合')),
  row('4. 纏繞植物代碼不合規', '例：N/L、0N、數字', q('B1 纏繞植物代碼不合規')),
  row('5. 數值欄非數值或超出範圍', '例：存活長度 40、70、90，光照度 660，偏斜 440，覆蓋度記 S、U', q('B1 數值欄非數值', 'B1 數值超出範圍', 'B1 真菌/昆蟲非0/1')),
  row('6. 主軸斷點與形態不符', 'S／P 卻有距離；B 無距離或記兩個值（例：2/2.5）', q('B3 S/P但斷點為數值', 'B3 B但斷點非數值(含兩個值)')),
  row('7. 纏繞植物與覆蓋度不符', 'L/V/S 但覆蓋度 0，或 N 但覆蓋度大於 0', q('B4 有纏繞但覆蓋度0', 'B4 纏繞N但覆蓋度>0')),
  row('8. 葉冠完整度大於枝冠完整度', '手冊規定葉冠 ≤ 枝冠；需判斷哪一個值記錯', q('B5 葉冠>枝冠')),
  row('9. P 的偏斜偏低', '偏斜 < 70（門檻待確認）', q('B6 P偏斜<70')),
];
const FIXW = [1500, 900, 3130, 3900];
const FIX = [
  ['Y0502355-0', 'Lan', '真菌有無 = 10', '改為 1；備註加「原真菌有無記 10」'],
  ['12391-1', 'Lan', '纏繞植物類別 = 0', '改為 N'],
  ['12864-0', 'Lan', '枝冠、葉冠完整度 = 95/20', '皆改為 20；備註加「該存活分枝的完整度為 95」'],
  ['15116-0', 'Lan', '纏繞植物類別 = 5', '改為 N'],
  ['15462-1', 'Lan', '主軸異常增生 = 6.2（斷點 N）', '斷點距離改為 6.2，主軸異常增生改為 5'],
  ['51657-0', 'NanI', '纏繞植物類別 = 0（覆蓋度 0）', '改為 N'],
  ['48975-6', 'NanI', '主軸偏斜 = N', '比對前一年資料，改為 0'],
  ['Y1900370-0', 'NanI', '整株存活狀態 = N5', '改為 M5'],
];
const sumCol = (rows, i) => rows.reduce((a, r) => a + r[2 + i], 0);
const B2026 = [sumCol(Brows, 0), sumCol(Brows, 1)];

const doc = new Document({
  styles: {
    default: { document: { run: { font: FONT, size: 22 } } },
    paragraphStyles: [
      { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal', quickFormat: true,
        run: { font: FONT, size: 28, bold: true, color: '1F3864' }, paragraph: { spacing: { before: 280, after: 120 }, keepNext: true, outlineLevel: 0 } },
      { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal', quickFormat: true,
        run: { font: FONT, size: 24, bold: true, color: '1F3864' }, paragraph: { spacing: { before: 200, after: 100 }, keepNext: true, outlineLevel: 1 } },
    ],
  },
  numbering: { config: [{ reference: 'b', levels: [{ level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 480, hanging: 240 } } } }] }] },
  sections: [{
    properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1134, bottom: 1134, left: 1238, right: 1238 } } },
    children: [
      new Paragraph({ alignment: AlignmentType.CENTER, spacing: { after: 80 }, children: [run('南仁山樹木健康調查　資料清理分類說明', { size: 32, bold: true })] }),
      new Paragraph({ alignment: AlignmentType.CENTER, spacing: { after: 240 }, children: [run('2026-12-22｜資料：欖仁溪樣區（Lan）、南仁山樣區 I（NanI）2022–2026', { size: 20, color: '595959' })] }),

      H1('一、目的'),
      P('為製作 2027 年記錄紙，須先完成 2026 年資料清理。資料問題分為兩類：'),
      bullet('A 類：可依手冊或已確認的規則，以程式統一處理。請確認規則後即可執行，每筆修改都保留原值與修改原因。'),
      bullet('B 類：須對照紙本或照片逐筆判斷。2022–2025 年的 B 類問題暫緩處理；2026 年的 B 類問題筆數不多，建議優先處理，或在 2027 年記錄紙上標註，由調查團隊現場複查。'),
      P('表中筆數為初步統計，規則確定後會再精算。除另有註明外，單位為「列」（一個分枝一年一列）。2022–2025 年以已整理的 xlsx（LAN、NAN1 各四年合併檔）為準計算；2026 年以原始 CSV 計算，歷年次數接續 xlsx。', { size: 20, color: '595959' }),

      H2('依 xlsx 修改的項目'),
      P('2022–2025 年以已整理的 xlsx（LAN、NAN1 四年合併檔）為清理基礎。下列狀況直接採用 xlsx 的修改，不再另行處理：'),
      bullet('存活狀態次數：補齊未帶次數的 D／M，並依「D、M 共用計數」改為連續（例：D1 消失記 M2）。'),
      bullet('復活：前一年記 D／M、今年記 A 者，前一年改為 A，觀察值以今年資料補值（已確認接受）。'),
      bullet('2023 年的 999：改為實際值。'),
      bullet('個別數值修正：Lan 約 40 格、NanI 約 20 格，以 xlsx 的值為準。'),
      bullet('NanI 2023 年缺列：xlsx 已補上 6 筆。'),
      bullet('非存活分枝的空值寫法：0、- 及空白統一為 NA。'),
      P('xlsx 未處理的項目（如欄位錯位、不合規代碼、座標、樹種名稱）仍依下列 A、B 類處理；2026 年無 xlsx，以原始 CSV 清理，存活狀態次數接續 xlsx。', { size: 20 }),
      H1('二、A 類：可依規則清理'),
      table(W, HEAD, Arows),
      P(''),
      P('說明：第 1–3 項依手冊「整株＝來自同一根系的所有分枝」，同一 TAG 的整株狀態由各分枝推算；第 5、6 項的次數依手冊「D、M 共用計數」，2022 年記為 D／M 者視為第 1 次記錄（已確認，與 xlsx 相同）。', { size: 20 }),

      H1('三、B 類：需逐筆回查'),
      table(W, HEAD, Brows),
      P(''),
      P(`2026 年 B 類合計約 Lan ${B2026[0]} 列、NanI ${B2026[1]} 列（同一列可能同時有多項問題）。`, { bold: true }),
      H2('已發現、暫不處理的問題'),
      P((() => { const a = q('A9 存活長度變短(僅標記)'), b = q('B8 存活長度短少≥2m且≥20%');
        return `存活長度比前一年短，但主軸形態不是 B 或 U：手冊規定存活長度應不小於前一年（B、U 時可變短）。2026 年 Lan ${a[0]} 列、NanI ${a[1]} 列；2022–2025 年 Lan ${a[2]} 列、NanI ${a[3]} 列。其中短少 2 m 以上且超過 20% 者，2026 年 Lan ${b[0]} 列、NanI ${b[1]} 列；2022–2025 年 Lan ${b[2]} 列、NanI ${b[3]} 列。多數可能是目測誤差，暫不處理，之後再訂篩選條件（例如是否應補記 B）。`; })()),
      P('其他需回查的個別情況：', {}),
      bullet('NanI 2022 年有 7 筆整段欄位錯位（例：96310-8、97057-1、55804-0）。'),
      bullet('NanI 2023 年原始檔有 8 筆缺列：xlsx 已補上 6 筆；52027-2（2022 年後即無記錄）與 53145-6 已不在 xlsx 中，請確認是否確定移除。'),

      H1('四、已確認的 2026 年個案修正'),
      P('下列 8 筆已與負責人確認，表中 2026 年筆數已扣除。其中 A 類第 15–18 項規則即由這些個案歸納而來。'),
      table(FIXW, ['TAG-b', '樣區', '原值', '修正'], FIX),
      P(''),
      H1('五、請負責人確認的規則'),
      H2('依手冊整理，請確認可直接套用'),
      bullet('同一 TAG 的整株狀態由分枝推算：任一分枝為 A，整株為 A；無 A 而有 D，整株為 D；分枝全為 M，整株為 M。'),
      bullet('「整株 M、分枝 D」：前後年分枝皆為 M 者，分枝改為 M；其餘依上一條推算整株狀態。'),
      bullet('分枝全為 D/M、整株記 A，但備註未寫「仍有 DBH 不足 1 cm 的活分枝」者，列入回查，不自動修改。'),
      H2('尚待確認'),
      bullet('纏繞植物組合代碼「比例較高者在前」：現場是否依此規定記錄？資料只有總覆蓋度，無各類別比例，無法從資料判斷順序是否正確（目前先保留原順序）。同一分枝、同一組類別前後年順序互換的筆數如下，供參考；互換多集中在 2024 年，部分覆蓋度不變（例：Lan 7650-0 由 V/L 改 L/V，覆蓋度皆 35），可能是未依比例排序，也可能是比例確實改變。'),
      table([2830, 1650, 1650, 1650, 1650], ['項目', '2023', '2024', '2025', '2026'], [
        ['Lan 順序互換', 2, 16, 0, 2], ['Lan 順序相同', 1, 54, 111, 122],
        ['NanI 順序互換', 3, 29, 3, 10], ['NanI 順序相同', 5, 84, 186, 205],
      ]),
      P(''),
      bullet('R／RBS（從舊斷折中復原）：手冊有此代碼，但歷年未使用，舊資料以 B→S 記錄（Lan 2023–2026 年依序 27、21、161、14 筆；NanI 73、7、131、9 筆）。是否列為正式代碼？歷史 B→S 是否轉為 R？代碼名稱用 R 或 RBS？'),
      bullet('主軸形態組合代碼：U/B 與 B/U 是否統一為 U/B（手冊寫法）？P/S、S/P、U/S、P/B、B/P 等手冊未定義的組合實際代表什麼？之後是否只允許 U/B？'),
      bullet('P（倒伏）為 2025 年新增代碼，2022–2024 年偏斜大的 S、U 記錄是否回補為 P？'),
      bullet('主軸斷點記兩個值（例：2/2.5、2.5/2.8、4.5/6）是否代表兩處斷點？正式資料如何記錄？'),
      bullet('分枝全為 D／M、整株卻記 A，且同一 TAG 連續多年如此者（Lan 9 株、NanI 11 株）：是否即為「仍有 DBH 不足 1 cm 的活分枝」，可統一補註備註並維持 A？'),
      bullet(`2022–2025 年 D 分枝仍記有枝冠、存活長度或光照度（Lan ${q('B2 D/M但有存活才有的值')[2]} 列、NanI ${q('B2 D/M但有存活才有的值')[3]} 列），多為 2026 規則訂定前照舊記錄殘存枝冠；是否改為空值，或保留原值？目前先不修改。`),
      bullet('P（倒伏）的偏斜門檻（手冊為 ≥ 80；2025–2026 兩樣區只記 P 者 41 筆，其中 8 筆 < 70）。'),

      H1('六、手冊與記錄紙需修正事項'),
      P('依資料清理過程發現，整理如下。標「待確認」者，依第五節確認結果修改。'),
      table([600, 2200, 4630, 2000], ['#', '位置', '修正內容', '狀態'], [
        ['1', '工作手冊｜主軸形態', '代碼名稱不一致：標題與資料備註寫 RBS，內文寫 R；內文「（R，recovered from broken…」括號未閉合。', '待確認（R／RBS）'],
        ['2', '工作手冊｜主軸形態', '補充可用的組合代碼（目前只有 U/B 一例），並註明其他組合不可使用。', '待確認'],
        ['3', '工作手冊｜主軸形態', '倒伏（P）的偏斜門檻：依確認結果修改「≥ 80°」。', '待確認'],
        ['4', '工作手冊｜主軸偏斜', '補充生長於斜坡者偏斜可大於 90°；「重心與與重力方向」多一個「與」。', '可直接修改'],
        ['5', '工作手冊｜主軸斷點距離', '強調 S、P 記 N，不可以 0 代替（NanI 2022、2025 年有 181 筆 S 記 0）；U 暫定記 N（2022–2025 年 0 與 N 混用，見第 18 項）。段落末有多餘的「。」。', '可直接修改（U 待確認）'],
        ['6', '工作手冊｜纏繞植物類別', '「比例較高者記在前」：資料無各類別比例，無法判斷現場是否遵守（同一分枝前後年順序互換 Lan 20 筆、NanI 45 筆，見第五節）；確認現場做法後，於手冊加強說明或改為固定順序。', '待確認'],
        ['7', '工作手冊｜存活狀態', '補充：分枝為 D、M 時，枝幹觀察欄一律填「-」，不記 0、NA 或沿用前次數值。', '可直接修改'],
        ['8', '工作手冊｜存活狀態', '補充：記到 D3／M3 後即退出清冊（歷年資料記到 D5、D6，清冊未依規定移除）。', '可直接修改'],
        ['9', '工作手冊｜存活狀態', '強調：分枝全為 D／M 而整株記 A 時，備註必須寫明「仍有 DBH 不足 1 cm 的活分枝」（目前皆未註明）。', '可直接修改'],
        ['10', '工作手冊｜存活狀態', '補充資料處理方式：復活時，前一年資料改為 A 並以今年資料補值。', '可直接修改'],
        ['11', '工作手冊｜樹木部位定義', '「point od measurement」應為「point of measurement」。', '可直接修改'],
        ['12', '工作手冊｜資料備註', '補充歷年記錄差異：樹冠被藤覆蓋度 2023 年起調查；2022 年首次記錄的 D、M 視為第 1 次。', '可直接修改'],
        ['13', '調查記錄紙｜表頭', '「PO M19」為誤植，改為 POM19（19 指 2019 年普查）。欄名改用 KJC 定名：主軸形態、異常增生度、葉冠直射光照度、樹冠被藤覆蓋度、真菌感染有無、昆蟲感染有無等；欄位順序依手冊（斷點距離在偏斜之前）。', '可直接修改'],
        ['14', '調查記錄紙｜頁尾', '頁尾仍寫「纏繞植物種類」，改為「類別」。補上手冊已有但頁尾未載的說明：D、M 次數記法（共用計數，例：D1 消失記 M2）、S／P／U 斷點記 N、光照度不含漫射光、纏繞植物比例高者在前、葉冠完整度 ≤ 枝冠完整度、D／M 分枝觀察欄填「-」、有無欄只填 0 或 1。', '可直接修改'],
        ['15', '調查記錄紙｜頁尾', '確認後補上：R／RBS 代碼、P 偏斜門檻、可用的形態組合代碼。', '待確認'],
        ['16', '調查記錄紙｜欄位', 'NanI 記錄紙缺調查者、紀錄者、拍照者、調查日期四欄，與 Lan 一致補上。預印的前次備註欄與本年備註欄名稱需區分。', '可直接修改'],
        ['17', 'KJC 對照表', '「樹冠被藤覆蓋度 2024 年起新增」應為 2023 年起（2023 年已有記錄）。', '可直接修改'],
        ['18', 'KJC 對照表', '定稿「U 記 0 m」與工作手冊及 2024–2026 實際記錄（N）不同，目前暫定記 N。', '待確認'],
        ['19', 'KJC 對照表', '第三部分「P 2024 年新增、真菌 2024 年起記有無，疑與表單差一年」：現行手冊已寫 2025 年，與資料相符，可結案。', '可直接修改'],
        ['20', 'xlsx 說明頁', '代號說明中 Li、VC 寫反：Li 欄實為纏繞植物類別，VC 欄為纏繞植物覆蓋度。', '可直接修改'],
      ]),
    ],
  }],
});
Packer.toBuffer(doc).then(b => { fs.writeFileSync(process.argv[3], b); console.log('written', B2026); });
