"""建立清理基礎資料：2022–2025 取自已整理的四年合併 xlsx，2026 取原始 CSV；各年再套用已確認的個案修正。

用法：python3 build_base.py <CSV 目錄> <xlsx 目錄> <輸出目錄>
CSV 目錄需有 {Lan,NanI}_{2022..2026}.csv；xlsx 目錄需有 LAN*.xlsx、NAN1*.xlsx。
輸出 {Lan,NanI}_{2022..2026}.csv，欄名沿用各年原始 CSV。
"""
import csv
import glob
import os
import re
import sys

from common import MAP, read_xlsx

XLSX = {'Lan': 'LAN*.xlsx', 'NanI': 'NAN1*.xlsx'}

# 已與負責人確認的個案修正（見 docs/.../mortality/field-definitions.md#已確認個案修正）
# 鍵：(樣區, 年度, TAG, b)；欄位用 common.MAP 的代碼，note 為附加備註
CONFIRMED = {
    ('Lan', 2026, 'Y0502355', '0'): {'fungi': '1', 'note': '原真菌有無記10'},
    ('Lan', 2026, '12391', '1'): {'climb': 'N'},
    ('Lan', 2026, '12864', '0'): {'crown': '20', 'leaf': '20', 'note': '該分枝的存活部分葉冠為95%'},
    ('Lan', 2026, '15116', '0'): {'climb': 'N'},
    ('Lan', 2026, '15462', '1'): {'brk': '6.2', 'abn': '5'},
    ('NanI', 2026, '51657', '0'): {'climb': 'N'},
    ('NanI', 2026, '48975', '6'): {'tilt': '0'},
    ('NanI', 2026, 'Y1900370', '0'): {'whole': 'M5'},
    ('Lan', 2022, '17373', '1'): {'form': 'S'},
    ('Lan', 2023, 'Y0500953', '0'): {'tilt': '40'},
    ('Lan', 2024, '2857', '0'): {'len': '7'},
    ('Lan', 2024, 'Y1805966', '1'): {'len': '4'},
    ('Lan', 2024, '7113', '0'): {'brk': '2.5/4'},
    ('NanI', 2022, '52110', '0'): {'form': 'S'},
    ('NanI', 2022, '55314', '0'): {'form': 'B'},
    ('NanI', 2022, '52841', '0'): {'form': 'S'},
    ('NanI', 2022, '50607', '0'): {'form': 'S'},
    ('NanI', 2022, '105-0238', '0'): {'form': 'S'},
    ('NanI', 2022, '51212', '0'): {'climb': 'V'},
    ('NanI', 2022, '55293', '0'): {'light': '60'},
    ('NanI', 2024, '110-0092', '1'): {'len': '4'},
    ('NanI', 2024, '109-0117', '0'): {'len': '7'},
    ('NanI', 2024, '96354', '0'): {'len': '9'},
}


def apply_fixes(site, year, header, rows):
    """rows 為 dict 列；依 CONFIRMED 修改，回傳套用筆數。"""
    col = {MAP[h]: h for h in header if h in MAP}
    note_col = next(h for h in header if h == 'Note' or h == f'Note{year}')
    used = 0
    for r in rows:
        fix = CONFIRMED.get((site, year, r['TAG'], r['b']))
        if not fix:
            continue
        used += 1
        for k, v in fix.items():
            if k == 'note':
                r[note_col] = '；'.join(x for x in (r[note_col], v) if x)
            else:
                r[col[k]] = v
    return used


def norm(v):
    v = (v or '').strip()
    if re.fullmatch(r'-?\d+\.\d+', v):
        v = ('%.4f' % float(v)).rstrip('0').rstrip('.')
    return v


def write(path, header, rows):
    with open(path, 'w', encoding='utf-8-sig', newline='') as f:
        w = csv.DictWriter(f, fieldnames=header)
        w.writeheader()
        w.writerows(rows)


def main(src, xlsx_dir, out):
    os.makedirs(out, exist_ok=True)
    applied = 0
    for site, pattern in XLSX.items():
        files = glob.glob(os.path.join(xlsx_dir, pattern))
        if len(files) != 1:
            sys.exit(f'{site}: 找不到唯一的 {pattern}')
        rows = read_xlsx(files[0])[1:]
        for y in range(2022, 2026):
            with open(os.path.join(src, f'{site}_{y}.csv'), encoding='utf-8-sig') as f:
                header = next(csv.reader(f))
            out_rows = []
            for r in rows:
                r = [norm(v) for v in r]
                if r[9] != str(y):
                    continue
                # xlsx 第 26 欄為昆蟲（ID）；2025 前的 CSV 無此欄
                r = r[:25] + (r[25:] if '昆蟲' in header else r[26:])
                out_rows.append(dict(zip(header, (r + [''] * len(header))[:len(header)])))
            applied += apply_fixes(site, y, header, out_rows)
            write(os.path.join(out, f'{site}_{y}.csv'), header, out_rows)
        with open(os.path.join(src, f'{site}_2026.csv'), encoding='utf-8-sig') as f:
            rows26 = list(csv.DictReader(f))
        header = list(rows26[0].keys())
        applied += apply_fixes(site, 2026, header, rows26)
        write(os.path.join(out, f'{site}_2026.csv'), header, rows26)
    if applied != len(CONFIRMED):
        sys.exit(f'個案修正只套用 {applied}／{len(CONFIRMED)} 筆，請檢查 TAG-b')
    print('輸出至', out)


if __name__ == '__main__':
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2], sys.argv[3])
