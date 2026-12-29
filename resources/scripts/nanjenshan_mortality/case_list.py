"""產生 2022–2025 年個案修正清單：原始 CSV 套用系統規則後，與已整理 xlsx 仍不同的格子。

「個案修正」工作表為採用 xlsx 值的對照表（刪除、補建、改值）；與規則衝突者以規則為準，列於「參考」工作表。

用法：python3 case_list.py <CSV 目錄> <xlsx 目錄> <輸出 xlsx> [<輸出 JSON>]

規則（見 field-definitions.md 歷史資料清理規則）：復活改之前的 D／M 為 A，分枝觀察值以復活當年補值、
有分枝為 A 者整株為 A、同 TAG 整株狀態依分枝統一、存活狀態次數重算、D／M 分枝觀察欄為空、
2022 年樹冠被藤覆蓋度為空。
xlsx 將原始 A 改為 D／M 者屬個案，先套用到原始資料再跑規則，避免誤判為復活。兩邊再做同樣的格式正規化後比對；
已確認個案（build_base.CONFIRMED）兩邊都套用。備註、調查者、紀錄者、Tag-B 死狀、昆蟲不比對
（備註原值為 999 者、原始檔無存活狀態而以 xlsx 補資料者除外）。
"""
import collections
import csv
import glob
import json
import os
import re
import sys

from common import MAP, read_xlsx, write_xlsx
from build_base import CONFIRMED, norm

YRS = range(2022, 2026)
XLSX = {'Lan': 'LAN*.xlsx', 'NanI': 'NAN1*.xlsx'}
OBS = ['len', 'form', 'brk', 'tilt', 'abn', 'crown', 'leaf', 'light', 'climb', 'cover', 'vine', 'fungi']
BG = ['X1', 'Y1', 'X2', 'Y2', 'Name', 'POM19', 'DBH']
NAMES = {'whole': '整株存活狀態', 'branch': '分枝存活狀態', 'len': '分枝存活長度', 'form': '主軸形態',
         'brk': '主軸斷點離樹基距離', 'tilt': '主軸偏斜', 'abn': '異常增生度', 'crown': '枝冠完整度',
         'leaf': '葉冠完整度', 'light': '葉冠直射光照度', 'climb': '纏繞植物類別', 'cover': '纏繞植物覆蓋度',
         'vine': '樹冠被藤覆蓋度', 'fungi': '真菌', 'note': '備註'}
FORM = {'B/U': 'U/B', 'B/P': 'P/B', 'P/S': 'P', 'S/P': 'P', 'U/S': 'U', 'B->S': 'S', 'S->B': 'B'}


def to_rows(header, values):
    r = {MAP.get(h, h): norm(v) for h, v in zip(header, values)}
    r['DBH'] = r.get('DBH') or r.get('D19', '')
    r['note'] = next((norm(v) for h, v in zip(header, values) if h.startswith('Note')), '')
    return r


def load_csv(src, site, y):
    with open(os.path.join(src, f'{site}_{y}.csv'), encoding='utf-8-sig') as f:
        rd = list(csv.reader(f))
    return {(r['TAG'], r['b']): r for r in (to_rows(rd[0], v) for v in rd[1:])}, rd[0]


def load_xlsx(xdir, site, headers):
    rows = read_xlsx(glob.glob(os.path.join(xdir, XLSX[site]))[0])[1:]
    out = {y: {} for y in YRS}
    for v in rows:
        v = [norm(x) for x in v]
        y = int(v[9])
        h = headers[y]
        v = v[:25] + (v[25:] if '昆蟲' in h else v[26:])
        r = to_rows(h, (v + [''] * len(h))[:len(h)])
        out[y][(r['TAG'], r['b'])] = r
    return out


def confirm(site, data):
    for y in YRS:
        for k, r in data[y].items():
            for f, v in CONFIRMED.get((site, y, k[0], k[1]), {}).items():
                if f != 'note':
                    r[f] = v


def letter(v):
    return v[:1].upper() if v[:1].upper() in ('A', 'D', 'M') else v


def apply_rules(data):
    keys = set().union(*[set(data[y]) for y in YRS])
    # 復活：之後出現 A 時，之前連續的 D／M 改為 A（整株、分枝各自判斷；只改狀態）
    # 整株的 A 須當年有分枝為 A 才算數（分枝全 D／M 卻記整株 A 者逐筆處理）
    alive = {(y, k[0]) for y in YRS for k, r in data[y].items() if letter(r['branch']) == 'A'}
    for lvl in ('branch', 'whole'):
        for k in keys:
            seq = [y for y in YRS if k in data[y]]
            for i, y in enumerate(seq):
                if letter(data[y][k][lvl]) != 'A' or (lvl == 'whole' and (y, k[0]) not in alive):
                    continue
                j = i - 1
                while j >= 0 and letter(data[seq[j]][k][lvl]) in ('D', 'M'):
                    p = data[seq[j]][k]
                    p[lvl] = 'A'
                    if lvl == 'branch':
                        for f in OBS:
                            p[f] = data[y][k][f]
                    j -= 1
    # 整株依分枝：有分枝 A 者整株 A；同 TAG 各列不同時依分枝統一
    for y in YRS:
        tags = collections.defaultdict(list)
        for k, r in data[y].items():
            tags[k[0]].append(r)
        for rs in tags.values():
            bs = {letter(r['branch']) for r in rs}
            if 'A' not in bs and len({letter(r['whole']) for r in rs}) < 2:
                continue
            w = 'A' if 'A' in bs else 'D' if 'D' in bs else 'M'
            for r in rs:
                if letter(r['whole']) != w:
                    r['whole'] = w
    # 次數重算（2022 年有次數者沿用）
    for lvl in ('whole', 'branch'):
        for k in keys:
            n = 0
            for y in YRS:
                r = data[y].get(k)
                if not r:
                    continue
                m = re.fullmatch(r'([DM])(\d*)', r[lvl].upper())
                if not m:
                    n = 0
                    continue
                n = (int(m[2]) if y == 2022 and m[2] else 1) if n == 0 else n + 1
                r[lvl] = f'{m[1]}{n}'


def normalize(r, y):
    """兩邊共用的格式正規化，避免規則以外的寫法差異。"""
    out = dict(r)
    if y == 2022:
        out['vine'] = ''
    for f in OBS + BG:
        v = out.get(f, '')
        out[f] = '' if v.upper() in ('NA', '-', '') else v
    if letter(out['branch']) in ('D', 'M'):
        for f in OBS:
            out[f] = ''
    out['form'] = FORM.get(out['form'], out['form'])
    if out['form'] in ('S', 'P', 'U') and out['brk'] in ('', '0', 'N'):
        out['brk'] = 'N'
    if re.fullmatch(r'\d+(\.\d+)?', out['fungi']):
        out['fungi'] = '1' if float(out['fungi']) > 0 else '0'
    return out


def collect(src, xdir):
    """回傳 (cases, added)：cases 為 (樣區, 年度, (TAG, b), 欄位, 原始值, xlsx 值, 類型, 規則套用後)；
    added 為補建列在 xlsx 的整列資料，鍵為 (樣區, 年度, (TAG, b))。"""
    cases, added = [], {}
    for site in XLSX:
        raw, headers = {}, {}
        for y in YRS:
            raw[y], headers[y] = load_csv(src, site, y)
        xl = load_xlsx(xdir, site, headers)
        confirm(site, raw)
        confirm(site, xl)
        orig = {y: {k: dict(r) for k, r in raw[y].items()} for y in YRS}
        pre = []  # xlsx 將 A 改為 D／M：先套用
        for y in YRS:
            for k in sorted(set(raw[y]) & set(xl[y])):
                for f in ('whole', 'branch'):
                    if letter(raw[y][k][f]) == 'A' and letter(xl[y][k][f]) in ('D', 'M'):
                        pre.append((site, y, k, NAMES[f], raw[y][k][f], xl[y][k][f], '存活狀態 A 改 D／M', ''))
                        raw[y][k][f] = letter(xl[y][k][f])
        cases += pre
        apply_rules(raw)
        for y in YRS:
            for k in sorted(set(raw[y]) - set(xl[y])):
                cases.append((site, y, k, '整列', '', '', '刪除列', ''))
            for k in sorted(set(xl[y]) - set(raw[y])):
                r = xl[y][k]
                added[(site, y, k)] = r
                cases.append((site, y, k, '整列', '', f"{r['whole']}/{r['branch']}", '補建列', ''))
            for k in sorted(set(raw[y]) & set(xl[y])):
                a, b, o = normalize(raw[y][k], y), normalize(xl[y][k], y), orig[y][k]
                for f in BG + ['whole', 'branch'] + OBS:
                    if a.get(f, '') == b.get(f, ''):
                        continue
                    if o.get(f) == '999':
                        kind = '999 實際值'
                    elif f in ('whole', 'branch'):
                        xl_mixed = f == 'whole' and len({letter(xl[y][kk]['whole']) for kk in xl[y] if kk[0] == k[0]}) > 1
                        kind = ('xlsx 未依規則（採規則）' if xl_mixed or letter(a[f]) == 'A' or letter(a[f]) == letter(b[f])
                                else '存活狀態')
                    elif f in BG:
                        kind = '背景資料'
                    elif letter(a['branch']) != letter(b['branch']) and letter(a['branch']) in ('A', 'D', 'M'):
                        continue  # 狀態差異已列於存活狀態，觀察欄差異隨之而來（原始檔未調查、無狀態者仍須補觀察值）
                    elif letter(o['branch']) in ('D', 'M') and letter(a['branch']) == 'A':
                        # xlsx 未補值：維持空值或原值（原值經同樣正規化，例：真菌 5 → 1）
                        ov = normalize(dict(o, branch='A'), y).get(f, '')
                        kind = 'xlsx 未依規則（採規則）' if b.get(f, '') in ('', ov) else '復活補值'
                    else:
                        kind = '觀察值'
                    cases.append((site, y, k, NAMES.get(f, f), o.get(f, ''), b.get(f, ''), kind, a.get(f, '')))
                if o['note'] == '999':
                    cases.append((site, y, k, '備註', '999', xl[y][k]['note'], '999 實際值', ''))
                elif letter(o['branch']) not in ('A', 'D', 'M') and xl[y][k]['note'] not in ('', '0', o['note']):
                    # 未調查而補資料者：保留 xlsx 註明補值來源的備註
                    cases.append((site, y, k, '備註', o['note'], xl[y][k]['note'], '觀察值', ''))
    return cases, added


def main(src, xdir, out_xlsx, out_json=None):
    cases, _ = collect(src, xdir)
    order = ['刪除列', '補建列', '存活狀態 A 改 D／M', '存活狀態', '999 實際值', '復活補值', '觀察值', '背景資料',
             'xlsx 未依規則（採規則）']
    cases.sort(key=lambda c: (order.index(c[6]), c[0], c[1], c[2]))
    head = ['樣區', '年度', 'TAG', 'b', '欄位', '原始值', '規則套用後', 'xlsx 值', '類型', '備註']
    rows = [[s, y, k[0], k[1], f, o, a, n, t, ''] for s, y, k, f, o, n, t, a in cases]

    def sheet(name, rs):
        return {'name': name, 'rows': [head] + rs, 'styles': [1] + [0] * len(rs),
                'widths': [6, 6, 12, 4, 16, 14, 14, 24, 20, 30], 'freeze': (0, 1), 'filter': True}
    ref = '（採規則）'
    write_xlsx(out_xlsx, [sheet('個案修正', [r for r in rows if ref not in r[8]]),
                          sheet('xlsx 未依規則（參考）', [r for r in rows if ref in r[8]])])
    cnt = collections.Counter((c[0], c[6]) for c in cases)
    for k, n in sorted(cnt.items()):
        print(*k, n)
    if out_json:
        with open(out_json, 'w', encoding='utf-8') as f:
            json.dump([dict(zip(head[:9], r[:9])) for r in rows], f, ensure_ascii=False, indent=1)


if __name__ == '__main__':
    if len(sys.argv) not in (4, 5):
        sys.exit(__doc__)
    main(*sys.argv[1:])
