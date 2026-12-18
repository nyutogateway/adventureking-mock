import os, re, sys, json, glob
from html.parser import HTMLParser
ROOT = sys.argv[1]
src = open(os.path.join(ROOT, 'shared/js/lang-en.js'), encoding='utf-8').read()
# extract 'key': 'value' pairs (single-quoted JS strings)
import subprocess
DICT = json.loads(subprocess.run(['node','-e',"global.window={};require('"+os.path.abspath(os.path.join(ROOT,'shared/js/lang-en.js'))+"');process.stdout.write(JSON.stringify(window.AK_EN))"],capture_output=True,text=True).stdout)
strs = []  # re.findall(r"'((?:[^'\\]|\\.)*)'", src[src.index('{'):])
for i in range(0, len(strs) - 1, 2):
    DICT[strs[i].replace("\\'", "'")] = strs[i+1]
JP = re.compile(r'[぀-ヿ㐀-鿿]')
PAT = [r'^(.+) を再生$', r'^(.+) をすべて見る$', r'^(.+) 一覧へ$', r'^(.+) 一覧$', r'^(\d{4})年の表紙$', r'^写真 (\d+)$', r'^(\d+)件$']
def ok(s):
    if s in DICT: return True
    m = re.match(r'^(.+) \| ADVENTURE KING$', s)
    if m and ok(m.group(1)): return True
    m = re.match(r'^(.+)（(.+)）$', s)
    if m and ok(m.group(1)) and ok(m.group(2)): return True
    m = re.match(r'^#(.+)$', s)
    if m and ok(m.group(1)): return True
    for p in PAT[:4]:
        m = re.match(p, s)
        if m: return ok(m.group(1)) if JP.search(m.group(1)) else True
    for p in PAT[4:]:
        if re.match(p, s): return True
    return False
class P(HTMLParser):
    def __init__(s):
        super().__init__(); s.stack=[]; s.skip=0; s.body=0; s.out=[]
    def handle_starttag(s, t, a):
        a=dict(a)
        void = t in ('img','br','meta','link','input','hr','source','use','path','circle','rect')
        sk = t in ('script','style','template') or 'data-no-translate' in a
        bd = 'post-body' in (a.get('class') or '').split()
        for k in ('aria-label','placeholder','alt','title'):
            v=a.get(k)
            if v and JP.search(v) and not s.skip: s.out.append(('attr', v.strip(), s.body>0))
        if not void:
            s.stack.append((t, sk, bd)); s.skip+=sk; s.body+=bd
    def handle_endtag(s, t):
        if t not in [x[0] for x in s.stack]: return
        while s.stack:
            tt, sk, bd = s.stack.pop(); s.skip-=sk; s.body-=bd
            if tt==t: break
    def handle_data(s, d):
        if s.skip: return
        k=d.strip()
        if k and JP.search(k): s.out.append(('text', k, s.body>0))
files = [f for f in glob.glob(os.path.join(ROOT,'*.html'))+glob.glob(os.path.join(ROOT,'posts/*.html')) if not re.search(r' \d+\.html$', f)]
miss = {}
for f in files:
    p=P(); p.feed(open(f,encoding='utf-8').read())
    for kind, s, inbody in p.out:
        if ok(s): continue
        rel=os.path.relpath(f,ROOT)
        area = 'body' if inbody else ('posts-chrome' if rel.startswith('posts/') else 'pages')
        miss.setdefault(s, set()).add((area, rel))
by = {}
for s, locs in miss.items():
    for area in {a for a,_ in locs}:
        by.setdefault(area, []).append(s)
for a, L in by.items():
    print(a, 'unique', len(L), 'chars', sum(len(x) for x in L))
json.dump({k: sorted({a for a,_ in v}) for k,v in miss.items()}, open(sys.argv[2],'w',encoding='utf-8'), ensure_ascii=False, indent=0)
print('files', len(files), 'dict', len(DICT))
