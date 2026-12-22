"""建立清理基礎資料：2022–2025 取自已整理的四年合併 xlsx，2026 取原始 CSV 並套用已確認的個案修正。

用法：python3 build_base.py <CSV 目錄> <xlsx 目錄> <輸出目錄>
CSV 目錄需有 {Lan,NanI}_{2022..2026}.csv；xlsx 目錄需有 LAN*.xlsx、NAN1*.xlsx。
輸出 {Lan,NanI}_{2022..2026}.csv，欄名沿用各年原始 CSV。
"""
import csv
import glob
import os
import re
import sys

from common import read_xlsx

XLSX = {'Lan': 'LAN*.xlsx', 'NanI': 'NAN1*.xlsx'}

# 2026 年已與負責人確認的個案修正（見 docs/.../mortality/field-definitions.md）
CONFIRMED_2026 = {
    ('Lan', 'Y0502355', '0'): {'真菌有無': '1', 'Note': '原真菌有無記10'},
    ('Lan', '12391', '1'): {'纏繞植物種類': 'N'},
    ('Lan', '12864', '0'): {'枝冠完整度': '20', '葉冠完整度': '20', 'Note': '該存活分枝的完整度為95'},
    ('Lan', '15116', '0'): {'纏繞植物種類': 'N'},
    ('Lan', '15462', '1'): {'主軸斷點離樹基距離': '6.2', '主軸異常增生': '5'},
    ('NanI', '51657', '0'): {'纏繞植物類別': 'N'},
    ('NanI', '48975', '6'): {'主軸偏斜': '0'},
    ('NanI', 'Y1900370', '0'): {'整株存活狀態': 'M5'},
}


def norm(v):
    v = (v or '').strip()
    if re.fullmatch(r'-?\d+\.\d+', v):
        v = ('%.4f' % float(v)).rstrip('0').rstrip('.')
    return v


def main(src, xlsx_dir, out):
    os.makedirs(out, exist_ok=True)
    for site, pattern in XLSX.items():
        files = glob.glob(os.path.join(xlsx_dir, pattern))
        if len(files) != 1:
            sys.exit(f'{site}: 找不到唯一的 {pattern}')
        rows = read_xlsx(files[0])[1:]
        for y in range(2022, 2026):
            with open(os.path.join(src, f'{site}_{y}.csv'), encoding='utf-8-sig') as f:
                header = next(csv.reader(f))
            with open(os.path.join(out, f'{site}_{y}.csv'), 'w', encoding='utf-8-sig', newline='') as f:
                w = csv.writer(f)
                w.writerow(header)
                for r in rows:
                    r = [norm(v) for v in r]
                    if r[9] != str(y):
                        continue
                    # xlsx 第 26 欄為昆蟲（ID）；2025 前的 CSV 無此欄
                    r = r[:25] + (r[25:] if '昆蟲' in header else r[26:])
                    w.writerow((r + [''] * len(header))[:len(header)])
        with open(os.path.join(src, f'{site}_2026.csv'), encoding='utf-8-sig') as f:
            rows26 = list(csv.DictReader(f))
        for r in rows26:
            fix = CONFIRMED_2026.get((site, r['TAG'], r['b']))
            if fix:
                fix = dict(fix)
                if 'Note' in fix:
                    note = fix.pop('Note')
                    r['Note'] = '；'.join(x for x in (r['Note'], note) if x)
                r.update(fix)
        with open(os.path.join(out, f'{site}_2026.csv'), 'w', encoding='utf-8-sig', newline='') as f:
            w = csv.DictWriter(f, fieldnames=list(rows26[0].keys()))
            w.writeheader()
            w.writerows(rows26)
    print('輸出至', out)


if __name__ == '__main__':
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2], sys.argv[3])
