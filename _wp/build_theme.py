"""テーマの素材をモックから写して、zip にする
・_mock/css/*.css → assets/css/、_mock/shared/css（reset・print・modal）→ assets/css/shared/
・_mock/shared/js/*.js → assets/js/
・ロゴ・VOICE のデータ・テーマの見本画像（screenshot.png）
・最後に _wp/adventureking.zip を作る（管理画面の「外観 → テーマ → 新規追加 → テーマのアップロード」で入れる）

  cd adventureking.jp
  python3 -I _wp/build_theme.py "$PWD"
"""
import os
import shutil
import sys
import zipfile

ROOT = sys.argv[1]
MOCK = os.path.join(ROOT, '_mock')
WP = os.path.join(ROOT, '_wp')
THEME = os.path.join(WP, 'adventureking')
A = os.path.join(THEME, 'assets')

os.makedirs(os.path.join(A, 'css', 'shared'), exist_ok=True)
os.makedirs(os.path.join(A, 'js'), exist_ok=True)
os.makedirs(os.path.join(A, 'img'), exist_ok=True)
os.makedirs(os.path.join(THEME, 'data'), exist_ok=True)

for f in os.listdir(os.path.join(MOCK, 'css')):
    if f.endswith('.css'):
        shutil.copyfile(os.path.join(MOCK, 'css', f), os.path.join(A, 'css', f))
for f in ('reset.css', 'print.css', 'modal.css'):
    shutil.copyfile(os.path.join(MOCK, 'shared', 'css', f), os.path.join(A, 'css', 'shared', f))
for f in os.listdir(os.path.join(MOCK, 'shared', 'js')):
    if f.endswith('.js'):
        shutil.copyfile(os.path.join(MOCK, 'shared', 'js', f), os.path.join(A, 'js', f))
shutil.copyfile(os.path.join(ROOT, 'wp-content/themes/advking/img/logo.png'), os.path.join(A, 'img', 'logo.png'))
shutil.copyfile(os.path.join(MOCK, '_build', 'voices.json'), os.path.join(THEME, 'data', 'voices.json'))
shutil.copyfile(os.path.join(MOCK, '_build', 'chat_icons.json'), os.path.join(THEME, 'data', 'chat_icons.json'))  # 対談の話し手の写真（wxr.py が作る）

# ABOUT は、モックの about.html の本文をそのままテンプレートにする（英語の辞書もそのまま効く）
import re
about = open(os.path.join(MOCK, 'about.html'), encoding='utf-8').read()
about = about[about.index('<main>') + len('<main>'):about.index('</main>')]
about = about.replace('../wp-content/themes/advking/img/logo.png', "<?php echo esc_url( AK_URI . '/assets/img/logo.png' ); ?>")
about = re.sub(r'(?:\.\./)?shared/img/w\d+/(.+?)\.avif', r'https://adventureking.jp/wp-content/uploads/\1', about)
about = about.replace('href="backnumber.html"', "href=\"<?php echo esc_url( get_post_type_archive_link( 'ak_issue' ) ); ?>\"")
open(os.path.join(THEME, 'page-about.php'), 'w', encoding='utf-8').write(
    "<?php\n/**\n * ABOUT（固定ページ「about」）。中身は _mock/about.html から build_theme.py が作る（直すときはモックを直して作り直す）\n */\nget_header();\n?>"
    + about.rstrip() + "\n<?php\nget_footer();\n")

# プライバシーポリシー・サイトのご利用について も、モックの本文をそのままテンプレートにする
for src, slug, name in (('privacy.html', 'privacy-policy', 'プライバシーポリシー'), ('terms.html', 'terms', 'サイトのご利用について')):
    body = open(os.path.join(MOCK, src), encoding='utf-8').read()
    body = body[body.index('<main>') + len('<main>'):body.index('</main>')]
    body = body.replace('href="index.html"', "href=\"<?php echo esc_url( home_url( '/' ) ); ?>\"")
    open(os.path.join(THEME, f'page-{slug}.php'), 'w', encoding='utf-8').write(
        f"<?php\n/**\n * {name}（固定ページ「{slug}」）。中身は _mock/{src} から build_theme.py が作る（直すときはモックを直して作り直す）\n */\nget_header();\n?>"
        + body.rstrip() + "\n<?php\nget_footer();\n")

# 記事・号の写真（インポートでアイキャッチが入らなかったときの予備）。WXR から「種類:スラッグ → 写真の URL」を作る
import json
import urllib.parse
import xml.etree.ElementTree as ET
NS = {'wp': 'http://wordpress.org/export/1.2/'}
items = ET.parse(os.path.join(MOCK, '_build', 'adventureking-wxr.xml')).getroot().findall('./channel/item')
att = {i.find('wp:post_id', NS).text: i.find('wp:attachment_url', NS).text
       for i in items if i.find('wp:post_type', NS).text == 'attachment'}
thumbs = {}
for i in items:
    for m in i.findall('wp:postmeta', NS):
        if m.find('wp:meta_key', NS).text == '_thumbnail_id' and m.find('wp:meta_value', NS).text in att:
            key = i.find('wp:post_type', NS).text + ':' + urllib.parse.unquote(i.find('wp:post_name', NS).text or '')
            thumbs[key] = att[m.find('wp:meta_value', NS).text]
json.dump(thumbs, open(os.path.join(THEME, 'data', 'thumbs.json'), 'w'), ensure_ascii=False, indent=0)
print('thumbs', len(thumbs))

# VOICE の出演者ごとのページ用。モックと同じまとめ方（出演者ごと・エピソード順）で、本誌の記事はモックのページから拾う
import html as _html
raw = json.load(open(os.path.join(MOCK, '_build', 'voices.json'), encoding='utf-8'))
posts = [i for i in items if i.find('wp:post_type', NS).text == 'post']
post_names = {i.find('wp:post_name', NS).text for i in posts}
post_by_title = {}
for i in posts:
    post_by_title.setdefault(_html.unescape(i.find('title').text or '').strip(), i.find('wp:post_name', NS).text)
guests, order = {}, []
for v in raw:
    key = re.sub(r'_\d+$', '', v['slug'])
    ja, _, en = [x.strip() for x in v['speaker'].partition('｜')]
    role = v['role'].replace('　', ' ').strip()
    if v['slug'] == 'inoran':
        ja, en, role = 'INORAN', '', 'LUNA SEA｜' + role
    if en.replace(' ', '').lower() == ja.replace(' ', '').lower():
        en = ''
    no = re.match(r'^#(\d+)', v['title'])
    ep = {'no': no.group(1) if no else '', 'date': v['date'], 'title': re.sub(r'^#\d+\s*', '', v['title']), 'audio': v['audio']}
    if key not in guests:
        page = os.path.join(MOCK, f'voice-{key}.html')
        arts = []
        if os.path.exists(page):
            for p, t in re.findall(r'class="piece[^"]*" href="posts/\d{8}-([^"]+)\.html".*?class="piece__title">(.*?)</h3>', open(page, encoding='utf-8').read(), re.S):
                p = urllib.parse.unquote(p)
                if p not in post_names:  # 日本語のスラッグの記事は、モックのファイル名と違うので題で探す
                    p = post_by_title.get(re.sub(r'<[^>]+>', '', t).strip(), p)
                if p not in arts:
                    arts.append(p)
        guests[key] = dict(key=key, ja=ja, en=en, role=role, profile=v['profile'], url=v['url'],
                           img=v['img'], photos=v['photos'], eps=[], arts=arts)
        order.append(key)
    guests[key]['eps'].append(ep)
for g in guests.values():
    g['eps'].sort(key=lambda e: (e['no'] or '0', e['date']))
    for e in g['eps']:
        del e['date']
json.dump([guests[k] for k in order], open(os.path.join(THEME, 'data', 'voice_guests.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=0)
print('voices', len(order), 'arts', sum(len(g['arts']) for g in guests.values()))

zpath = os.path.join(WP, 'adventureking.zip')
with zipfile.ZipFile(zpath, 'w', zipfile.ZIP_DEFLATED) as z:
    for base, _, files in os.walk(THEME):
        for f in files:
            if f.startswith('.'):
                continue
            full = os.path.join(base, f)
            z.write(full, os.path.relpath(full, WP))
print('wrote', zpath, os.path.getsize(zpath) // 1024, 'KB')
