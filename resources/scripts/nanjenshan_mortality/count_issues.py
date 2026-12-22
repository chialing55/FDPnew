"""統計各類問題筆數（Lan、NanI；2026 與 2022–2025 分列）。

用法：python3 count_issues.py <build_base 輸出目錄> <輸出 JSON>
輸出 JSON 鍵為「樣區|期間|項目」，供 make_cleaning_doc.js 使用。
"""
import collections, json, re, sys
from common import load as _load, num, YEARS as Y
DATA = sys.argv[1]
load = lambda site, y: _load(DATA, site, y)
OBS=['len','form','brk','tilt','abn','crown','leaf','light','climb','cover','vine','fungi','insect']
C=collections.Counter()   # (site,period,item) -> n
def per(y): return '2026' if y==2026 else '2022-2025'
def add(site,y,item,n=1): C[(site,per(y),item)]+=n
from common import STATUS_CODE as code
for site in ('Lan','NanI'):
    R={y:load(site,y) for y in Y}
    K={y:{(r['TAG'],r['b']):r for r in R[y]} for y in Y}
    # ---- A1 numbering recompute (shared count; 2022 unnumbered → 1; NanI 2022 numbered kept)
    keys=set().union(*[set(K[y]) for y in Y])
    for lvl in ('whole','branch'):
        for k in keys:
            n=0
            for y in Y:
                r=K[y].get(k)
                if not r: continue
                v=r[lvl].upper()
                m=re.fullmatch(r'([DM])(\d?)',v)
                if not m: n=0; continue
                if n==0: exp=int(m[2]) if (y==2022 and m[2]) else 1
                else: exp=n+1
                n=exp
                if not m[2]: add(site,y,f'A1 {lvl}未帶編號')
                elif int(m[2])!=exp: add(site,y,f'A1 {lvl}編號與重算不符')
                if lvl=='branch' and y==2026 and exp>=3: add(site,y,'A1 2026分枝已達第3次以上(2027不列入)')
    for y in Y:
        byTag=collections.defaultdict(list)
        for r in R[y]: byTag[r['TAG']].append(r)
        for t,rs in byTag.items():
            bs=[r['branch'].upper()[:1] for r in rs]
            der='A' if 'A' in bs else ('D' if 'D' in bs else ('M' if bs and all(b=='M' for b in bs) else None))
            rec={r['whole'].upper()[:1] for r in rs}
            if der and rec!={der}:
                add(site,y,'A2 同TAG整株狀態與分枝推算不符(TAG數)')
                add(site,y,'A2 同TAG整株狀態與分枝推算不符(列數)',sum(1 for r in rs if r['whole'].upper()[:1]!=der))
                if len(rec)>1: add(site,y,'A2a 其中同TAG整株狀態不一致(TAG數)')
            for r in rs:
                if r['whole'].upper()[:1]=='M' and r['branch'].upper()[:1]=='D':
                    k=(r['TAG'],r['b'])
                    pv=K.get(y-1,{}).get(k,{}).get('branch','').upper()[:1]; nx=K.get(y+1,{}).get(k,{}).get('branch','').upper()[:1]
                    if pv=='M' and nx in('M',''): add(site,y,'A3 整株M分枝D：前後年分枝為M→分枝改M')
                    else: add(site,y,'A3 整株M分枝D：依分枝推算整株改D或A')
        for r in R[y]:
            B=r['branch'].upper(); W=r['whole'].upper()
            if not code.match(W): add(site,y,'B1 整株狀態碼不合規')
            if not code.match(B): add(site,y,'B1 分枝狀態碼不合規')
            if B[:1] in('D','M'):
                ph=[c for c in OBS if c in r and r[c] in('0','NA','-','')]
                if any(r.get(c,'') not in('0','NA','-','') for c in OBS if c in r):
                    if any(num(r.get(c,'')) and float(r[c])>0 for c in ('len','crown','leaf','light')): add(site,y,'B2 D/M但有存活才有的值')
                if any(r.get(c,'')=='0' for c in ('form','climb')) or any(r.get(c,'') in('NA','-') for c in OBS if c in r):
                    add(site,y,'A4 非存活分枝觀察欄以0/NA/-填寫→null')
                continue
            if B!='A': continue
            f=r['form'].upper(); fr=r['form']
            if fr and fr!=fr.upper(): add(site,y,'A5 代碼小寫→大寫')
            if f in('B/U',): add(site,y,'A5 主軸形態B/U→U/B')
            if f and not re.fullmatch(r'[SBUP]|U/B|B/U',f): add(site,y,'B1 主軸形態代碼不合規/未定義組合')
            c=r['climb'].upper()
            if r['climb'] and r['climb']!=c: add(site,y,'A5 代碼小寫→大寫')
            if '/' in c and re.fullmatch(r'[LVS](/[LVS])+',c): add(site,y,'A5 纏繞植物組合代碼(順序待確認)')
            if c and not re.fullmatch(r'N|[LVS](/[LVS])*',c): add(site,y,'B1 纏繞植物代碼不合規')
            bk=r['brk']
            if f=='U' and bk=='0': add(site,y,'A6 U斷點記0(待確認0或N)')
            if f=='U' and bk=='N': add(site,y,'A6 U斷點記N(待確認0或N)')
            if f=='S' and bk=='0': add(site,y,'A6 S斷點記0→N(待確認)')
            if f in('S','P') and bk not in('N','0',''): add(site,y,'B3 S/P但斷點為數值')
            if f=='B' and not num(bk): add(site,y,'B3 B但斷點非數值(含兩個值)')
            if '/' in bk: add(site,y,'B3 斷點記兩個值')
            for col,hi in (('len',25),('abn',100),('crown',100),('leaf',100),('light',100),('cover',100),('vine',100),('tilt',180)):
                v=r.get(col,'')
                if v=='999': add(site,y,'A7 999→null(待確認)'); continue
                if v and v not in('NA','-') and not num(v):
                    if not(col=='vine' and y==2022): add(site,y,'B1 數值欄非數值')
                elif num(v) and not(0<=float(v)<=hi): add(site,y,'B1 數值超出範圍')
            fu=r.get('fungi','')
            if y<=2024 and num(fu) and float(fu)>1 : add(site,y,'A8 真菌百分比→有無')
            if y>=2025 and fu not in('0','1','','NA','-'): add(site,y,'B1 真菌/昆蟲非0/1')
            cv=r['cover']
            if c and c!='N' and re.fullmatch(r'[LVS](/[LVS])*',c) and cv=='0': add(site,y,'B4 有纏繞但覆蓋度0')
            if c=='N' and num(cv) and float(cv)>0 and cv!='999': add(site,y,'B4 纏繞N但覆蓋度>0')
            if num(r['leaf']) and num(r['crown']) and float(r['leaf'])>float(r['crown']): add(site,y,'B5 葉冠>枝冠')
            if 'P' in f and num(r['tilt']) and float(r['tilt'])<70: add(site,y,'B6 P偏斜<70')
            if 'P' in f and '/' in f: add(site,y,'B6 P/S、P/B等組合')
            p=K.get(y-1,{}).get((r['TAG'],r['b']))
            if p:
                if p['branch'].upper()[:1] in('D','M'): add(site,y,'B7 復活(D/M→A)')
                if p['branch'].upper()=='A' and num(p['len']) and num(r['len']) and 'B' not in f and 'U' not in f:
                    d=float(p['len'])-float(r['len'])
                    if d>0: add(site,y,'A9 存活長度變短(僅標記)')
                    if d>=2 and d>=0.2*float(p['len']): add(site,y,'B8 存活長度短少≥2m且≥20%')
    # ---- new system-inferable rules
    for y in Y:
        for r in R[y]:
            k=(r['TAG'],r['b']); p=K.get(y-1,{}).get(k)
            for lvl,oth in (('whole','branch'),('branch','whole')):
                v=r[lvl].upper()
                if v and not code.match(v):
                    o=r[oth].upper(); m=re.fullmatch(r'[A-Z](\d)',v)
                    if m and re.fullmatch(r'[DM]'+m[1],o): add(site,y,'R1 狀態碼字母錯誤，可由同列狀態推定')
            if r['branch'].upper()!='A': continue
            if y>=2025:
                for c in ('fungi','insect'):
                    if r.get(c)=='10': add(site,y,'R2 有無欄記10→1')
            c=r['climb']
            if c and re.fullmatch(r'\d+',c) and r['cover']=='0': add(site,y,'R3 纏繞類別記數字且覆蓋度0→N')
            for col in ('tilt','len','abn','crown','leaf','light','cover'):
                v=r.get(col,'')
                if v and v not in('NA','-') and not num(v) and '/' not in v and p and num(p.get(col,'')): add(site,y,'R4 數值欄非數值，以前一年值為建議')
    allk=set().union(*[set(K[y]) for y in Y])
    for k in allk:
        cs=[tuple(K[y][k][c] for c in ('X1','Y1','X2','Y2')) for y in Y if k in K[y]]
        mode=collections.Counter(cs).most_common(1)[0][0]
        for y in Y:
            if k in K[y] and tuple(K[y][k][c] for c in ('X1','Y1','X2','Y2'))!=mode: add(site,y,'R5 座標與其他年度不同→依多數年度')
        for y in Y:
            if k in K[y] and ('?' in K[y][k]['Name'] or '\ufffd' in K[y][k]['Name']): add(site,y,'R6 樹種名稱亂碼→依植物名錄')
    for y in Y:
        if y==2022: add(site,y,'A10 2022樹冠被藤覆蓋度未調查→null',sum(1 for r in R[y] if r['branch'].upper()=='A'))
json.dump({'|'.join(k):v for k,v in C.items()},open(sys.argv[2],'w'),ensure_ascii=False)
items=sorted({k[2] for k in C})
print(f"{'item':48} Lan26 Lan22-25 NanI26 NanI22-25")
for it in items:
    print(f"{it:48} {C[('Lan','2026',it)]:5} {C[('Lan','2022-2025',it)]:8} {C[('NanI','2026',it)]:6} {C[('NanI','2022-2025',it)]:8}")
