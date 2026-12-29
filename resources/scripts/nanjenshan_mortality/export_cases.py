"""產生系統匯入用的個案修正資料檔（database/data/njs_mortality_case_corrections.json）。

用法：python3 export_cases.py <CSV 目錄> <xlsx 目錄> <輸出 JSON>

內容依序為：已確認個案（build_base.CONFIRMED），以及 case_list.py「個案修正」工作表的各筆
（不含「xlsx 未依規則（參考）」）。系統讀取方式見 app/Services/NjsMortality/CaseCorrections.php。
"""
import collections
import datetime
import json
import sys

from build_base import CONFIRMED
from case_list import NAMES, collect

# case_list／common 的內部代號 → raw 欄名
FIELDS = {
    'whole': 'whole_status', 'branch': 'branch_status', 'len': 'living_length', 'form': 'stem_form',
    'brk': 'break_height', 'tilt': 'leaning', 'abn': 'abnormal_growth', 'crown': 'branch_crown',
    'leaf': 'leaf_crown', 'light': 'light', 'climb': 'climber', 'cover': 'climber_cover', 'vine': 'crown_vine',
    'fungi': 'fungi', 'insect': 'insect', 'deadnote': 'branch_dead_form', 'note': 'note',
    'X1': 'x1', 'Y1': 'y1', 'X2': 'x2', 'Y2': 'y2', 'Name': 'name', 'POM19': 'pom19', 'DBH': 'dbh',
    'TAG': 'tag', 'b': 'b', '調查者': 'surveyor', '紀錄者': 'recorder',
}
LABELS = {label: code for code, label in NAMES.items()}

CODES = {
    '刪除列': 'xlsx_delete', '補建列': 'xlsx_insert', '存活狀態 A 改 D／M': 'xlsx_status_dead',
    '存活狀態': 'xlsx_status', '999 實際值': 'xlsx_999', '復活補值': 'xlsx_revival_fill',
    '觀察值': 'xlsx_observation', '背景資料': 'xlsx_background',
}


def field(label):
    return FIELDS[LABELS.get(label, label)]


def main(src, xdir, out):
    items = []
    for (site, y, tag, b), fix in CONFIRMED.items():
        for f, v in fix.items():
            base = {'plot': site, 'year': y, 'tag': tag, 'b': b, 'code': 'confirmed',
                    'reason': '已確認個案（調查欄位說明）'}
            if f == 'note':
                items.append(base | {'action': 'append_note', 'field': 'note', 'value': v})
            else:
                items.append(base | {'action': 'set', 'field': FIELDS[f], 'value': v})

    cases, added = collect(src, xdir)
    for site, y, k, label, old, new, kind, _ in cases:
        if '採規則' in kind:
            continue
        base = {'plot': site, 'year': y, 'tag': k[0], 'b': k[1], 'code': CODES[kind], 'reason': f'xlsx 整理檔：{kind}'}
        if kind == '刪除列':
            items.append(base | {'action': 'delete'})
        elif kind == '補建列':
            row = added[(site, y, k)]
            values = {FIELDS[c]: v for c, v in row.items() if c in FIELDS and v != ''}
            values['note'] = row.get('note', '')
            if values['note'] == '未紀錄':  # xlsx 以後一年資料補值的列，備註註明來源
                values['note'] += f'；[以 {y + 1} 年資料補]'
            items.append(base | {'action': 'insert', 'values': values})
        else:
            items.append(base | {'action': 'set', 'field': field(label), 'old': old, 'value': new})

    with open(out, 'w', encoding='utf-8') as f:
        json.dump({'generated_at': datetime.date.today().isoformat(), 'cases': items}, f, ensure_ascii=False, indent=1)
        f.write('\n')
    for (code, plot), n in sorted(collections.Counter((i['code'], i['plot']) for i in items).items()):
        print(plot, code, n)


if __name__ == '__main__':
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    main(*sys.argv[1:])
