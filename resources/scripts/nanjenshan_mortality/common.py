"""南仁山樹木健康資料整理共用函式：欄名對照、讀檔、xlsx 讀寫（僅用標準函式庫）。"""
import csv
import os
import re
import zipfile
from xml.etree import ElementTree as ET
from xml.sax.saxutils import escape

YEARS = list(range(2022, 2027))
SITES = ('Lan', 'NanI')

# 各年原始欄名 → 內部代號
MAP = {
    '整株狀態': 'whole', '整株存活狀態': 'whole',
    'Tag-B狀態': 'branch', 'Tag.B狀態': 'branch', '分枝存活狀態': 'branch',
    '存活長度': 'len', '樹冠光照度': 'light', '葉冠光照度': 'light',
    '葉冠完整度': 'leaf', '枝冠完整度': 'crown',
    '真菌感染度': 'fungi', '真菌有無': 'fungi',
    '纏繞植物': 'climb', '纏繞植物種類': 'climb', '纏繞植物類別': 'climb',
    '纏繞覆蓋度': 'cover', '纏繞植物覆蓋度': 'cover', 'Tag-B死狀': 'deadnote',
    '主軸形態': 'form', '主軸型態': 'form',
    '主軸斷點離離': 'brk', '主軸斷點距離': 'brk', '主軸斷點離樹基距離': 'brk',
    '主軸偏斜': 'tilt', '主軸異常度': 'abn', '主軸異常增生度': 'abn', '主軸異常增生': 'abn',
    '樹冠被藤蓋比': 'vine', '樹冠被藤覆蓋度': 'vine', '樹冠被藤覆蓋程度': 'vine',
    '昆蟲': 'insect', '昆蟲有無': 'insect',
}

# 內部代號 → KJC 定名（依工作手冊順序）
KJC_COLS = [
    ('whole', '整株存活狀態'), ('branch', '分枝存活狀態'), ('len', '分枝存活長度'),
    ('form', '主軸形態'), ('brk', '主軸斷點離樹基距離'), ('tilt', '主軸偏斜'),
    ('abn', '異常增生度'), ('crown', '枝冠完整度'), ('leaf', '葉冠完整度'),
    ('light', '葉冠直射光照度'), ('climb', '纏繞植物類別'), ('cover', '纏繞植物覆蓋度'),
    ('vine', '樹冠被藤覆蓋度'), ('fungi', '真菌感染有無'), ('insect', '昆蟲感染有無'),
]

STATUS_CODE = re.compile(r'^(A|[DM][1-9]?)$')


def num(v):
    return re.fullmatch(r'-?\d+(\.\d+)?', v or '') is not None


def load(data_dir, site, year):
    """讀取 {site}_{year}.csv，欄名轉為內部代號，值去除首尾空白。"""
    path = os.path.join(data_dir, f'{site}_{year}.csv')
    with open(path, encoding='utf-8-sig') as f:
        return [{MAP.get(k, k): (v or '').strip() for k, v in r.items()} for r in csv.DictReader(f)]


def read_xlsx(path, sheet='sheet1'):
    """讀取 xlsx 工作表為二維串列（字串）。"""
    ns = '{http://schemas.openxmlformats.org/spreadsheetml/2006/main}'
    z = zipfile.ZipFile(path)
    shared = []
    if 'xl/sharedStrings.xml' in z.namelist():
        for si in ET.fromstring(z.read('xl/sharedStrings.xml')).iter(ns + 'si'):
            shared.append(''.join(t.text or '' for t in si.iter(ns + 't')))
    rows = []
    for r in ET.fromstring(z.read(f'xl/worksheets/{sheet}.xml')).iter(ns + 'row'):
        row = {}
        for c in r.iter(ns + 'c'):
            col = 0
            for ch in re.match(r'[A-Z]+', c.get('r'))[0]:
                col = col * 26 + ord(ch) - 64
            v = c.find(ns + 'v')
            if c.get('t') == 's' and v is not None:
                val = shared[int(v.text)]
            elif c.get('t') == 'inlineStr':
                val = ''.join(x.text or '' for x in c.iter(ns + 't'))
            else:
                val = v.text if v is not None else ''
            row[col - 1] = val
        if row:
            rows.append([row.get(i, '') for i in range(max(row) + 1)])
    return rows


def _col(n):
    s = ''
    while n:
        n, r = divmod(n - 1, 26)
        s = chr(65 + r) + s
    return s


# 樣式索引：0 一般、1 表頭、2 前一年（灰斜體）、3 一般＋底色、4 前一年＋底色、5 標題粗體
_STYLES = '''<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="3"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font><font><i/><sz val="10"/><color rgb="FF666666"/><name val="Arial"/></font></fonts>
<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>
<fill><patternFill patternType="solid"><fgColor rgb="FFD9E2EC"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF2F6FA"/></patternFill></fill></fills>
<borders count="2"><border/><border><bottom style="thin"><color rgb="FF999999"/></bottom></border></borders>
<cellStyleXfs count="1"><xf/></cellStyleXfs>
<cellXfs count="6">
<xf fontId="0" fillId="0" borderId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
<xf fontId="1" fillId="2" borderId="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
<xf fontId="2" fillId="0" borderId="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
<xf fontId="0" fillId="3" borderId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
<xf fontId="2" fillId="3" borderId="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
<xf fontId="1" fillId="0" borderId="0"/>
</cellXfs></styleSheet>'''


def write_xlsx(path, sheets):
    """sheets: [{'name', 'rows', 'styles'(每列樣式索引), 'widths', 'freeze'(欄,列), 'filter'(bool)}]；值一律存為文字。"""
    def sheet_xml(s):
        out = ['<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
               '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">']
        fx, fy = s.get('freeze', (0, 0))
        if fx or fy:
            out.append(f'<sheetViews><sheetView workbookViewId="0"><pane xSplit="{fx}" ySplit="{fy}" '
                       f'topLeftCell="{_col(fx + 1)}{fy + 1}" activePane="bottomRight" state="frozen"/></sheetView></sheetViews>')
        out.append('<cols>' + ''.join(f'<col min="{i}" max="{i}" width="{w}" customWidth="1"/>'
                                      for i, w in enumerate(s['widths'], 1)) + '</cols><sheetData>')
        for ri, (row, st) in enumerate(zip(s['rows'], s['styles']), 1):
            cells = ''.join(f'<c r="{_col(ci)}{ri}" t="inlineStr" s="{st}"><is><t xml:space="preserve">{escape(str(v))}</t></is></c>'
                            for ci, v in enumerate(row, 1))
            out.append(f'<row r="{ri}">{cells}</row>')
        out.append('</sheetData>')
        if s.get('filter'):
            out.append(f'<autoFilter ref="A1:{_col(len(s["rows"][0]))}{len(s["rows"])}"/>')
        out.append('</worksheet>')
        return ''.join(out)

    n = len(sheets)
    with zipfile.ZipFile(path, 'w', zipfile.ZIP_DEFLATED) as z:
        z.writestr('[Content_Types].xml',
                   '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                   '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                   '<Default Extension="xml" ContentType="application/xml"/>'
                   '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                   '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                   + ''.join(f'<Override PartName="/xl/worksheets/sheet{i}.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                             for i in range(1, n + 1)) + '</Types>')
        z.writestr('_rels/.rels',
                   '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                   '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>')
        z.writestr('xl/workbook.xml',
                   '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
                   'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'
                   + ''.join(f'<sheet name="{escape(s["name"])}" sheetId="{i}" r:id="rId{i}"/>' for i, s in enumerate(sheets, 1))
                   + '</sheets></workbook>')
        z.writestr('xl/_rels/workbook.xml.rels',
                   '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                   + ''.join(f'<Relationship Id="rId{i}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet{i}.xml"/>'
                             for i in range(1, n + 1))
                   + f'<Relationship Id="rId{n + 1}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>')
        z.writestr('xl/styles.xml', _STYLES)
        for i, s in enumerate(sheets, 1):
            z.writestr(f'xl/worksheets/sheet{i}.xml', sheet_xml(s))
