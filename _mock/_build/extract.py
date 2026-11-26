import re, glob, json, os, sys, html
root = sys.argv[1]
out = []
for f in sorted(glob.glob(os.path.join(root, '20[0-9][0-9]/[0-9][0-9]/[0-9][0-9]/*/index.html'))):
    s = open(f, encoding='utf-8', errors='ignore').read()
    rel = os.path.relpath(os.path.dirname(f), root)
    y, m, d, slug = rel.split('/')
    m_hdr = re.search(r'<img src="([^"]+)"></div>\s*<div class="header_ttl_area">', s)
    cat = re.search(r'class="cat-ttl">([^<]*)<', s)
    h1 = re.search(r'<h1>(.*?)</h1>', s, re.S)
    h2 = re.search(r'<h2>(.*?)</h2>', s, re.S)
    img = m_hdr.group(1) if m_hdr else None
    if img: img = img.replace('../../../../', '')
    clean = lambda x: html.unescape(re.sub(r'<[^>]+>', ' ', x)).strip() if x else ''
    out.append(dict(date=f'{y}-{m}-{d}', path=rel + '/index.html', cat=clean(cat.group(1)) if cat else '',
                    title=clean(h1.group(1)) if h1 else '', sub=clean(h2.group(1)) if h2 else '', img=img))
out.sort(key=lambda a: a['date'], reverse=True)
json.dump(out, sys.stdout, ensure_ascii=False, indent=1)
