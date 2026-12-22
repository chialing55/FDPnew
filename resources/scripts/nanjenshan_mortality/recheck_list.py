"""產生 2026 年需逐筆回查清單（xlsx，兩樣區各一工作表），每筆附前一年資料。

用法：python3 recheck_list.py <build_base 輸出目錄> <輸出 xlsx>
"""
import collections
import re
import sys

from common import KJC_COLS, STATUS_CODE, load, num, write_xlsx

SHEETS = {'Lan': '欖仁溪 Lan', 'NanI': '南仁山 I NanI'}
RANGES = (('len', 25), ('abn', 100), ('crown', 100), ('leaf', 100), ('light', 100),
          ('cover', 100), ('vine', 100), ('tilt', 180))
NAMES = dict(KJC_COLS)


def issues(rows26):
    iss = collections.defaultdict(list)
    by_tag = collections.defaultdict(list)
    for r in rows26:
        by_tag[r['TAG']].append(r)
    for tag, rs in by_tag.items():
        if 'A' not in [x['branch'].upper()[:1] for x in rs] and 'A' in [x['whole'].upper()[:1] for x in rs]:
            for x in rs:
                iss[(tag, x['b'])].append('分枝全為D/M，整株記A（備註未說明）')
    for r in rows26:
        k = (r['TAG'], r['b'])
        if not STATUS_CODE.match(r['whole'].upper()) or not STATUS_CODE.match(r['branch'].upper()):
            iss[k].append('狀態碼不合規')
        if r['branch'].upper() != 'A':
            continue
        form, brk, climb, cover = r['form'].upper(), r['brk'], r['climb'].upper(), r['cover']
        if form and not re.fullmatch(r'[SBUP]|U/B|B/U', form):
            iss[k].append('主軸形態代碼不合規或未定義組合')
        if climb and not re.fullmatch(r'N|[LVS](/[LVS])*', climb):
            iss[k].append('纏繞植物代碼不合規')
        for col, hi in RANGES:
            v = r.get(col, '')
            if (v and v not in ('NA', '-') and not num(v)) or (num(v) and not 0 <= float(v) <= hi):
                iss[k].append(f'數值欄非數值或超出範圍（{NAMES[col]}）')
        if r.get('fungi') not in ('0', '1', '', '-', 'NA') or r.get('insect') not in ('0', '1', '', '-', 'NA'):
            iss[k].append('有無欄非0/1')
        if form in ('S', 'P') and brk not in ('N', '0', ''):
            iss[k].append('S/P 但斷點有距離')
        if form == 'B' and not num(brk):
            iss[k].append('B 但斷點無數值或記兩個值')
        if climb and climb != 'N' and re.fullmatch(r'[LVS](/[LVS])*', climb) and cover == '0':
            iss[k].append('有纏繞植物但覆蓋度為0')
        if climb == 'N' and num(cover) and float(cover) > 0:
            iss[k].append('纏繞植物N但覆蓋度>0')
        if num(r['leaf']) and num(r['crown']) and float(r['leaf']) > float(r['crown']):
            iss[k].append('葉冠完整度>枝冠完整度')
        if 'P' in form and num(r['tilt']) and float(r['tilt']) < 70:
            iss[k].append('P 偏斜<70')
    return iss


def main(data, out):
    header = ['問題', 'TAG', 'b', '樹種', '年度'] + [n for _, n in KJC_COLS] + ['備註']
    widths = [34, 11, 4, 12, 13] + [9] * len(KJC_COLS) + [40]
    sheets = []
    for site, sheet in SHEETS.items():
        rows26 = load(data, site, 2026)
        prev = {(r['TAG'], r['b']): r for r in load(data, site, 2025)}
        cur = {(r['TAG'], r['b']): r for r in rows26}
        iss = issues(rows26)
        rows, styles = [header], [1]
        for i, k in enumerate(sorted(iss, key=lambda k: (iss[k][0], k))):
            band = 3 if i % 2 else 0
            r, p = cur[k], prev.get(k)
            rows.append(['；'.join(dict.fromkeys(iss[k])), k[0], k[1], r['Name'], '2026']
                        + [r.get(c, '') for c, _ in KJC_COLS] + [r.get('Note', '')])
            rows.append(['', k[0], k[1], r['Name'], '2025（前一年）']
                        + ([p.get(c, '') for c, _ in KJC_COLS] + [p.get('Note2025', '')] if p
                           else ['（無資料）'] + [''] * len(KJC_COLS)))
            styles += [band, 4 if band else 2]
        sheets.append({'name': sheet, 'rows': rows, 'styles': styles, 'widths': widths,
                       'freeze': (5, 1), 'filter': True})
        print(site, '回查記錄', len(iss))
    notes = ['南仁山樹木健康 2026 年需逐筆回查清單', '',
             '每筆記錄兩列：第一列為 2026 年原始資料（已套用負責人確認的個案修正），第二列（灰色斜體）為 2025 年資料（採 xlsx 整理版本）。',
             '「問題」欄列出該筆的所有問題，以「；」分隔。', '「分枝全為D/M，整株記A」列出該 TAG 的所有分枝。', '欄名採 KJC 定名，順序依工作手冊。']
    sheets.append({'name': '說明', 'rows': [[t] for t in notes], 'styles': [5] + [0] * (len(notes) - 1), 'widths': [110]})
    write_xlsx(out, sheets)


if __name__ == '__main__':
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2])
