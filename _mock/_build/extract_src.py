"""posts/*.html の、英語の辞書にない日本語の文言（本文など）を記事ごとに取り出す → _build/en_src/<名前>.json"""
import os, re, sys, json, glob
sys.argv = [sys.argv[0], sys.argv[1], '/dev/null']
exec(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'audit.py')).read().split("files = [")[0])
OUT = os.path.join(ROOT, '_build', 'en_src')
os.makedirs(OUT, exist_ok=True)
tot = 0; n = 0
for f in sorted(glob.glob(os.path.join(ROOT, 'posts/*.html'))):
    if re.search(r' \d+\.html$', f): continue
    p = P(); p.feed(open(f, encoding='utf-8').read())
    seen = []
    for k, s, ib in p.out:
        if not ok(s) and s not in seen: seen.append(s)
    if not seen: continue
    name = os.path.basename(f)[:-5]
    json.dump(seen, open(os.path.join(OUT, name + '.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=0)
    tot += sum(map(len, seen)); n += 1
print(n, 'posts', tot, 'chars')
