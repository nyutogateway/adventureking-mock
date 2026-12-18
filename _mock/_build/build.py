"""モックの全ページを生成する。
b/index.html（手書き）からヘッダー・フッターを取り出し、
各テンプレート（記事・対談・一覧・ABOUT・バックナンバー）のページを作る。
"""
import html
import json
import os
import re
import sys
import unicodedata
import urllib.parse

ROOT = sys.argv[1]
SCRATCH = os.path.dirname(os.path.abspath(__file__))
MOCK = os.path.join(ROOT, '_mock')
U = '../../wp-content/uploads/'

arts = json.load(open(os.path.join(SCRATCH, 'articles.json'), encoding='utf-8'))
# 見出し用の画像がロゴだけ（ほぼ黒）の記事は、本文の写真をカードに使う
for _a in arts:
    if (_a['img'] or '').endswith('2023/12/IMG_5846_PC.jpg'):
        _a['img'] = 'wp-content/uploads/2023/12/IMG_5708.jpg'
BYPATH = {unicodedata.normalize('NFC', a['path']): a for a in arts}


def esc(s):
    return html.escape(s, quote=True)


def clean(raw):
    t = re.sub(r'<br\s*/?>', '\n', raw)
    t = re.sub(r'</p>\s*', '\n\n', t)
    t = html.unescape(re.sub(r'<[^>]+>', '', t))
    t = t.replace('\xa0', ' ')
    t = re.sub(r'[ \t]+\n', '\n', t)
    t = re.sub(r'\n{3,}', '\n\n', t)
    return t.strip()


def paras(text, cls=None):
    """空行で段落に分け、段落内の改行は <br> にする"""
    c = f' class="{cls}"' if cls else ''
    out = []
    for p in re.split(r'\n\s*\n', text):
        p = p.strip()
        if p:
            out.append(f'<p{c}>' + '<br>'.join(esc(x.strip()) for x in p.split('\n')) + '</p>')
    return '\n'.join(out)


def strip_up(src):
    return re.sub(r'^(\.\./)+', '', src)


# ------------------------------------------------------------------
# 記事データの取り出し
# ------------------------------------------------------------------
def tokens(path, start, end):
    s = open(os.path.join(ROOT, path), encoding='utf-8').read()
    a = s.index(start)
    b = s.index(end, a)
    body = s[a:b]
    pat = (r'class="(chat_grid_[lr])'
           r'|<img[^>]+src="([^"]+)"[^>]*>'
           r'|<div class="(siteorigin-widget-tinymce|lead|creator)[^"]*"\s*>(.*?)</div>')
    for m in re.finditer(pat, body, re.S):
        if m.group(1):
            yield ('ROW', m.group(1))
        elif m.group(2):
            yield ('IMG', strip_up(m.group(2)))
        else:
            t = clean(m.group(4))
            if t:
                yield ('TXT', t)


def parse_interview():
    path = '2026/08/16/kenji-sakaguchi/index.html'
    items, turn, credit, closing, profile = [], None, None, None, None
    seen_turn = False
    for kind, val in tokens(path, 'class="entry-content"', 'entry-footer'):
        if kind == 'ROW':
            if turn:
                items.append(('turn', turn))
            turn = {'side': 'host' if val.endswith('l') else 'guest', 'icon': None, 'name': None, 'text': []}
            seen_turn = True
        elif kind == 'IMG':
            if '/2026/08/web' in val:
                if turn:
                    items.append(('turn', turn))
                    turn = None
                items.append(('photo', val))
            elif turn is not None:
                turn['icon'] = val
                if turn['side'] == 'guest':  # 右側の発言はアイコンが最後に来る
                    items.append(('turn', turn))
                    turn = None
        else:
            if turn is not None:
                if turn['name'] is None:
                    turn['name'] = val
                else:
                    turn['text'].append(val)
            elif not seen_turn:
                credit = val
            elif closing is None:
                closing = val
            else:
                profile = val
    if turn:
        items.append(('turn', turn))
    # 本文の最後の写真はプロフィール写真として使う
    profile_photo = None
    if items and items[-1][0] == 'photo':
        profile_photo = items.pop()[1]
    return items, credit, closing, profile, profile_photo


def parse_article():
    path = '2023/12/25/星のや京都/index.html'
    toks = list(tokens(path, '<header class="entry-header">', 'class="area-index"'))
    lead, credit, flow, info = None, None, [], None
    for kind, val in toks:
        if kind == 'IMG':
            # 冒頭の写真：元のヘッダー画像はロゴ中心なので、客室の写真を見開きに使う
            if 'IMG_5846_PC' in val or 'IMG_5708' in val:
                continue
            flow.append(('photo', val))
        elif lead is None:
            lead = val
        elif credit is None:
            credit = val
        elif val.startswith('星のや京都\n'):
            info = val
        elif len(val) < 40 and '\n' not in val:
            flow.append(('heading', val))
        else:
            flow.append(('text', val))
    return lead, credit, flow, info


def parse_ranking():
    s = open(os.path.join(ROOT, '2026/08/16/kenji-sakaguchi/index.html'), encoding='utf-8').read()
    s = s[s.index('<h2>RANKING</h2>'):]
    out = []
    for m in re.finditer(r'<div class="visual-post[^"]*"><a href="([^"]+)"[^>]*>.*?<img src="([^"]+)".*?class="txt-ttl">(.*?)</div>', s, re.S):
        href = unicodedata.normalize('NFC', strip_up(m.group(1)))
        out.append({'path': href, 'img': strip_up(m.group(2)), 'title': clean(m.group(3))})
    return out[:5]


# ------------------------------------------------------------------
# リンクの付け替え（モック内で回遊できるように）
# ------------------------------------------------------------------
# 記事のデータベース（articles.json）から、記事ごとのページを posts/ に作る。
# カードはその記事のページへ直接移動する（作り込んだ2本だけは既存のページへ）
SPECIAL = {
    '2026/08/16/kenji-sakaguchi/index.html': 'interview.html',
    unicodedata.normalize('NFC', '2023/12/25/星のや京都/index.html'): 'article.html',
}


def _post_names():
    names, used = {}, set()
    for i, a in enumerate(arts):
        p = unicodedata.normalize('NFC', a['path'])
        y, m, d, slug = p.split('/')[:4]
        s = re.sub(r'[^a-z0-9]+', '-', urllib.parse.unquote(slug).lower()).strip('-') or 'post'
        name = f'{y}{m}{d}-{s}'
        if name in used:
            name = f'{name}-{i}'
        used.add(name)
        names[p] = name + '.html'
    return names


POSTNAME = _post_names()


def target(path):
    path = unicodedata.normalize('NFC', path)
    if 'cover-gallery' in path:
        return 'backnumber.html'
    a = BYPATH.get(path)
    if a:
        return SPECIAL.get(path) or 'posts/' + POSTNAME[path]
    if a and a['cat'] == 'INTERVIEW':
        return 'interview.html'
    return 'article.html'


def rewrite_body_links(s):
    s = re.sub(r'href="\.\./\.\./(20\d\d/\d\d/\d\d/[^"]+/index\.html)"', lambda m: f'href="{target(m.group(1))}"', s)
    s = re.sub(r'href="\.\./\.\./(?:category|tag|author)/[^"]*"', 'href="list.html"', s)
    s = s.replace('href="../../about-us/index.html"', 'href="about.html"')
    return s


def rewrite_nav(s):
    s = rewrite_body_links(s)
    s = s.replace('href="#interview"', 'href="list.html"')
    s = s.replace('href="#travel"', 'href="travel.html"')
    s = s.replace('href="#column"', 'href="column.html"')
    s = s.replace('href="#cover"', 'href="backnumber.html"')
    s = s.replace('href="#video"', 'href="video.html"')
    for a in ('voice', 'media', 'latest'):
        s = s.replace(f'href="#{a}"', f'href="index.html#{a}"')
    return s


MOCKBAR = re.compile(r'\n*<nav class="mockbar".*?</nav>\n*', re.S)
MOCKBAR_CSS = '<link rel="stylesheet" href="../shared/css/mockbar.css">\n'
CSS_ANCHOR = '<link rel="stylesheet" href="../shared/css/modal.css">\n'


def drop_mockbar(s):
    """A案・B案・現行の切り替えバーを外す（B案に決まったので不要）"""
    return MOCKBAR.sub('\n\n', s)


# ------------------------------------------------------------------
# 共通パーツ
# ------------------------------------------------------------------
ARROW = '<svg width="18" height="18" aria-hidden="true"><use href="#i-arrow"/></svg>'


def card(a, cls='card', label=None, sub=True, img_cls=''):
    lab = label or a['cat'] or 'ARTICLE'
    ic = f' class="{img_cls}"' if img_cls else ''
    s = f'<p class="card__sub">{esc(a["sub"].splitlines()[0])}</p>' if sub and a.get('sub') else ''
    return (f'<a class="{cls}" href="{target(a["path"])}">\n'
            f'  <figure class="card__media"><img{ic} src="../../{a["img"]}" alt="" loading="lazy"></figure>\n'
            f'  <div class="card__body"><p class="card__label">{esc(lab)}</p>'
            f'<h3 class="card__title">{esc(ttl(a))}</h3>{s}</div>\n'
            f'</a>')


def share(url):
    q = urllib.parse.quote(url, safe='')
    return ('<ul class="share">\n'
            '  <li class="share__label">SHARE</li>\n'
            f'  <li><a href="https://www.facebook.com/sharer/sharer.php?u={q}" target="_blank" rel="noopener" aria-label="Facebook でシェア"><svg width="18" height="18" aria-hidden="true"><use href="#i-facebook"/></svg></a></li>\n'
            f'  <li><a href="https://twitter.com/intent/tweet?url={q}" target="_blank" rel="noopener" aria-label="X でシェア"><svg width="16" height="16" aria-hidden="true"><use href="#i-x"/></svg></a></li>\n'
            '</ul>')


def post_hero(img, cat, title, sub, date, img_cls=''):
    ic = f' class="{img_cls}"' if img_cls else ''
    return (f'<header class="post-hero">\n'
            f'  <figure class="post-hero__media"><img{ic} src="../../{img}" alt=""></figure>\n'
            f'  <div class="post-hero__text">\n'
            f'    <p class="post-hero__cat">{esc(cat)}</p>\n'
            f'    <h1 class="post-hero__title">{esc(title)}</h1>\n'
            f'    <p class="post-hero__sub">{esc(sub)}</p>\n'
            f'  </div>\n'
            f'</header>')


def pager(prev, nxt, back_label, back_href='list.html'):
    def one(a, dir_label, cls):
        if not a:
            return f'<span class="pager__item {cls} is-empty"></span>'
        img = (f'<figure class="pager__media"><img src="../../{a["img"]}" alt="" loading="lazy"></figure>'
               if a.get('img') else '')
        return (f'<a class="pager__item {cls}" href="{target(a["path"])}">{img}'
                f'<span class="pager__text"><span class="pager__dir">{dir_label}</span>'
                f'<span class="pager__title">{esc(ttl(a))}</span></span></a>')
    return ('<nav class="pager" aria-label="前後の記事">\n'
            f'  {one(prev, "PREV", "pager__item--prev")}\n'
            f'  <a class="pager__back" href="{back_href}">{back_label}</a>\n'
            f'  {one(nxt, "NEXT", "pager__item--next")}\n'
            '</nav>')


# 最新号の購入バナー（すべての記事の下に同じものを置く）
# ・号が変わったら、ここだけ直す。buy の URL は購入先が決まったら差し替える（今は仮）
ISSUE = {
    'name': 'Kenji Sakaguchi',
    'catch': '知行合一な冒険野郎',
    'cover': 'wp-content/uploads/2026/08/PC.jpg',
    'story': 'interview.html',
    'buy': 'https://akbooks.base.shop/items/152731247',  # 公式オンラインストア（BASE）の最新号 ISSUE 107 のページ
    'shop': 'https://akbooks.base.shop/',  # 公式オンラインストア（AKBOOKS）
    'amazon': 'https://www.amazon.co.jp/stores/ADVENTURE-KING%E7%B7%A8%E9%9B%86%E9%83%A8/author/B0GYBGVYB2/allbooks',  # Amazon の編集部ストア
}
# オンラインストアで買える号（新しい順）。表紙は shared/img/store/<商品番号>.jpg
STORE_ISSUES = [
    ('152731247', 'ISSUE 107', 'Summer 2026', ''),
    ('151260891', 'ISSUE 106', 'Summer', ''),
    ('151260771', '2025 Spring', '', ''),
    ('151260597', 'ISSUE 104', 'Autumn / Winter 2024', ''),
    ('151260296', 'ISSUE 103', 'Summer 2024', ''),
    ('151260207', 'ISSUE 102', 'Spring 2024', ''),
    ('151260131', 'ISSUE 101', 'Winter 2023', ''),
]
BUY_ATTR = ' target="_blank" rel="noopener"'  # 購入先は別のタブで開く


def buy_banner():
    i = ISSUE
    return f'''<aside class="buy-banner" aria-labelledby="buy-banner-title">
    <div class="buy-banner__inner container">
      <a class="buy-banner__cover issue-cover" href="{i["story"]}">
        <img class="issue-cover__photo" src="../../{i["cover"]}" alt="最新号の表紙" loading="lazy">
        <img class="issue-cover__logo" src="../../wp-content/themes/advking/img/logo.png" alt="" width="849" height="153">
      </a>
      <div class="buy-banner__text">
        <p class="buy-banner__label"><span class="buy-banner__en">Now on Sale</span><span>最新号 発売中</span></p>
        <h2 class="buy-banner__title" id="buy-banner-title">{esc(i["name"])}</h2>
        <p class="buy-banner__sub">{esc(i["catch"])}</p>
        <p class="buy-banner__note">全国の書店にて発売中</p>
        <p class="buy-banner__links"><a class="buy-banner__btn" href="{i["buy"]}"{BUY_ATTR}>Buy Now</a><a class="buy-banner__btn buy-banner__btn--line" href="{i["story"]}">Cover Story</a></p>
      </div>
    </div>
  </aside>'''


def related(items, title_ja, cls_grid):
    pieces = '\n'.join(piece(a, pcls(DESIGN)) for a in items[:3])
    return (f'<section class="ed-section related" aria-labelledby="related-title">\n'
            f'  <div class="container">\n'
            f'    {ed_head("—", "Related", title_ja, mod="ed-head--rule", hid="related-title")}\n'
            f'    <div class="{cls_grid}">\n{pieces}\n    </div>\n'
            f'  </div>\n'
            f'</section>')


def side(design):
    """記事ページのサイドバー"""
    latest = [a for a in arts if a['img']][:4]
    rows = '\n'.join(
        f'<li><a class="row row--small" href="{target(a["path"])}"><figure class="row__media"><img src="../../{a["img"]}" alt="" loading="lazy"></figure>'
        f'<div class="row__body"><p class="row__meta"><span class="tag">{esc(a["cat"] or "ARTICLE")}</span></p><h3 class="row__title">{esc(ttl(a))}</h3></div></a></li>'
        for a in latest)
    picks = '\n'.join(
        f'<li><a class="row row--small" href="{target(r["path"])}"><figure class="row__media"><img src="../../{r["img"]}" alt="" loading="lazy"></figure>'
        f'<div class="row__body"><h3 class="row__title">{esc(r["title"])}</h3></div></a></li>'
        for r in RANKING)
    return (f'<aside class="post-side">\n'
            f'  <div class="post-side__block"><h2 class="post-side__title">LATEST</h2><ol class="latest-list">\n{rows}\n</ol></div>\n'
            f'  <div class="post-side__block"><h2 class="post-side__title">PICK UP</h2><ul class="latest-list">\n{picks}\n</ul></div>\n'
            f'</aside>')


# ------------------------------------------------------------------
# ページ本体
# ------------------------------------------------------------------
def page_interview(design):
    items, credit, closing, profile, profile_photo = parse_interview()
    # 聞き手のアイコンは、元記事で途中から変わるので一番多いものに統一する
    host_icons = [v['icon'] for k, v in items if k == 'turn' and v['side'] == 'host']
    host_icon = max(set(host_icons), key=host_icons.count)
    body = []
    for kind, val in items:
        if kind == 'photo':
            body.append(f'<figure class="post-photo post-photo--full"><img src="../../{val}" alt="" loading="lazy"></figure>')
        else:
            t = val
            icon = host_icon if t['side'] == 'host' else t['icon']
            name = 'AK' if t['side'] == 'host' else t['name']
            body.append(
                f'<div class="chat__turn chat__turn--{t["side"]}">\n'
                f'  <div class="chat__who">\n'
                f'    <figure class="chat__icon"><img src="../../{icon}" alt="" loading="lazy"></figure>\n'
                f'    <p class="chat__name">{esc(name)}</p>\n'
                f'  </div>\n'
                f'  <div class="chat__bubble">\n'
                + '\n'.join(paras(x) for x in t['text']) +
                '\n  </div>\n</div>')
    plines = profile.split('\n')
    prof_name, prof_role = plines[0], plines[1]
    prof_rest = '\n'.join(plines[2:]).strip()
    prev = BYPATH['2026/08/02/theinterview/index.html']
    rel = [BYPATH[p] for p in ('2025/11/18/megumi/index.html', '2025/11/16/inoran-3/index.html',
                                '2025/08/28/mariya-nishiuchi/index.html', '2025/11/18/edouardcossy/index.html')]
    real_url = 'https://adventureking.jp/2026/08/16/kenji-sakaguchi/'
    return f'''
  <article class="post post--interview">
    {post_hero('wp-content/uploads/2026/08/PC.jpg', 'INTERVIEW', 'Kenji Sakaguchi', '知行合一な冒険野郎', '2026-08-16')}
    <div class="post-layout container">
      <div class="post-body">
        <div class="post-meta">
          {paras(re.sub(r'\n\s*\n', '\n', credit), 'post-credit')}
          {share(real_url)}
        </div>
        <div class="chat">
{chr(10).join(body)}
        </div>
        <div class="post-closing">
          {paras(closing)}
        </div>
        <aside class="profile">
          <figure class="profile__photo"><img src="../../{profile_photo}" alt="" loading="lazy"></figure>
          <div class="profile__text">
            <p class="profile__label">PROFILE</p>
            <h2 class="profile__name">{esc(prof_name)}</h2>
            <p class="profile__role">{esc(prof_role)}</p>
            {paras(prof_rest)}
          </div>
        </aside>
        <ul class="post-tags">
          <li><a href="list.html">#坂口憲二</a></li>
          <li><a href="list.html">#COVER STORY</a></li>
          <li><a href="list.html">#INTERVIEW</a></li>
        </ul>
        {pager(prev, None, 'INTERVIEW 一覧へ')}
      </div>
      {side(design)}
    </div>
  </article>
  {buy_banner()}
  {related(rel, 'あわせて読みたい', 'rhythm')}
'''


def page_article(design):
    lead, credit, flow, info = parse_article()
    body, photo_in_section = [], 0
    for kind, val in flow:
        if kind == 'heading':
            body.append(f'<h2 class="post-heading">{esc(val)}</h2>')
            photo_in_section = 0
        elif kind == 'photo':
            size = ['full', 'wide', 'column'][min(photo_in_section, 2)] if photo_in_section < 3 else 'column'
            body.append(f'<figure class="post-photo post-photo--{size}"><img src="../../{val}" alt="" loading="lazy"></figure>')
            photo_in_section += 1
        else:
            body.append(paras(val))
    photos = [v for k, v in flow if k == 'photo']
    total = len(photos)
    slides = '\n'.join(
        f'              <li class="gallery__slide{" is-active" if i == 0 else ""}" aria-hidden="{str(i != 0).lower()}"><img src="../../{v}" alt="写真 {i + 1}" loading="lazy"></li>'
        for i, v in enumerate(photos))
    thumbs = '\n'.join(
        f'            <li><button type="button" data-gallery-thumb aria-label="写真 {i + 1}" aria-current="{str(i == 0).lower()}"><img src="../../{v}" alt="" loading="lazy"></button></li>'
        for i, v in enumerate(photos))
    # 施設情報（URL は元記事で別の施設のものになっていたので外す）
    lines = [x.strip() for x in info.split('\n') if x.strip() and not x.strip().startswith('http')]
    rows = []
    for ln in lines[1:]:
        if '：' in ln:
            k, v = ln.split('：', 1)
            rows.append(f'<div><dt>{esc(k.replace("　", "").strip())}</dt><dd>{esc(v.strip())}</dd></div>')
    prev = BYPATH.get(unicodedata.normalize('NFC', '2022/02/06/界-ポロト/index.html'))
    nxt = BYPATH['2025/11/18/laurent-perrier-tales-of-grand-siecle/index.html']
    rel_paths = ['2023/03/27/flowerislandresort/index.html', '2023/04/16/hidden-gems-of-negros/index.html',
                 '2026/01/09/gastronomy-in-madrid-vol-1/index.html', '2021/08/10/vol-25-星のや沖縄/index.html']
    rel = [BYPATH[unicodedata.normalize('NFC', p)] for p in rel_paths]
    real_url = 'https://adventureking.jp/2023/12/25/星のや京都/'
    return f'''
  <article class="post post--article">
    {post_hero('wp-content/uploads/2023/12/IMG_5708.jpg', 'ADVENTURE JAPAN', '星のや京都', '平安貴族の“みやび”に包まれる場所', '2023-12-25')}
    <div class="post-layout container">
      <div class="post-body">
        {paras(lead, 'post-lead')}
        <div class="post-meta">
          {paras(re.sub(r'\n\s*\n', '\n', credit), 'post-credit')}
          {share(real_url)}
        </div>
{chr(10).join(body)}
        <aside class="info">
          <p class="info__label">INFORMATION</p>
          <h2 class="info__title">{esc(lines[0])}</h2>
          <dl class="info__list">
            {chr(10).join(rows)}
          </dl>
        </aside>
        <ul class="post-tags">
          <li><a href="list.html">#星のや</a></li>
          <li><a href="list.html">#京都</a></li>
          <li><a href="list.html">#ADVENTURE JAPAN</a></li>
        </ul>
        {pager(prev, nxt, 'TRAVEL 一覧へ')}
      </div>
      {side(design)}
    </div>
    <section class="post-gallery" data-gallery aria-roledescription="carousel" aria-labelledby="gallery-title">
      <div class="container">
        <p class="post-gallery__title" id="gallery-title">Gallery</p>
        <div class="gallery">
          <div class="gallery__stage" tabindex="0">
            <ul class="gallery__slides">
{slides}
            </ul>
            <button class="gallery__nav gallery__nav--prev" type="button" data-gallery-prev aria-label="前の写真"><svg width="22" height="22" aria-hidden="true"><use href="#i-prev"/></svg></button>
            <button class="gallery__nav gallery__nav--next" type="button" data-gallery-next aria-label="次の写真"><svg width="22" height="22" aria-hidden="true"><use href="#i-next"/></svg></button>
          </div>
          <p class="gallery__count"><span data-gallery-current>01</span><span class="gallery__total"> / {total:02d}</span></p>
          <ul class="gallery__thumbs">
{thumbs}
          </ul>
        </div>
      </div>
    </section>
  </article>
  {buy_banner()}
  {related(rel, 'あわせて読みたい', 'rhythm')}
'''


# ------------------------------------------------------------------
# 記事ごとのページ（データベースの全記事・両案）
# ------------------------------------------------------------------
TRAVEL_CATS = ('TRAVEL', 'OVERSEAS', 'ADVENTURE JAPAN', 'DOMESTIC', 'Special Travel')


def group_of(a):
    if a['cat'] == 'INTERVIEW':
        return 'interview'
    if a['cat'] in TRAVEL_CATS:
        return 'travel'
    if a['cat'] == 'COLUMN':
        return 'column'
    return 'other'


GROUP_LIST = {'interview': ('list.html', 'INTERVIEW 一覧へ'), 'travel': ('travel.html', 'TRAVEL 一覧へ'),
              'column': ('column.html', 'COLUMN 一覧へ'), 'other': ('list.html', '記事一覧へ')}


def full_img(src):
    """本文の写真：縮小版（-300x200 など）より元の大きさのものを使う。手元にないものは外す"""
    if src.startswith('http') or src.startswith('data:'):
        return None
    src = strip_up(src)
    big = re.sub(r'-\d+x\d+(\.\w+)$', r'\1', src)
    for c in (big, src):
        if os.path.exists(os.path.join(ROOT, urllib.parse.unquote(c))):
            return c
    return None


def short_name(name):
    """「ADVENTURE KING (以下：AK)」「坂口憲二（以下：坂口）」→ 以下の呼び名"""
    if not name:
        return ''
    m = re.search(r'以下[：:]?\s*([^)）]+)', name)
    return m.group(1).strip() if m else name.strip()


def parse_post(a):
    s = open(os.path.join(ROOT, a['path']), encoding='utf-8').read()
    s0 = s.index('class="entry-content"')
    ends = [i for i in (s.find('class="area-index"', s0), s.find('</article>', s0)) if i > 0]
    body = s[s0:min(ends)]
    pick = lambda cls: (clean(m.group(1)) if (m := re.search(rf'<div class="{cls}">(.*?)</div>', body, re.S)) else '')
    lead, credit = pick('lead'), pick('creator')
    body = re.sub(r'<div class="article_ttl_area">.*?(?=<div class="entry-content-text">)', '', body, flags=re.S)
    body = re.sub(r'<div class="sns-share">.*?</ul>\s*</div>', '', body, flags=re.S)
    blocks = []
    for ch in re.split(r'<div id="pg-', body):
        side_m = re.search(r'chat_grid_([lr])', ch)
        if side_m:
            imgs = [x for x in (full_img(v) for v in re.findall(r'<img[^>]+src="([^"]+)"', ch)) if x]
            hm = re.search(r'<h[1-6][^>]*>(.*?)</h[1-6]>', ch, re.S)
            name = clean(hm.group(1)) if hm else ''
            texts = [t for t in (clean(p) for p in re.findall(r'<p[^>]*>(.*?)</p>', ch, re.S)) if len(t) > 1]
            if texts:
                blocks.append(('turn', {'side': 'host' if side_m.group(1) == 'l' else 'guest',
                                        'icon': imgs[0] if imgs else None, 'name': short_name(name), 'text': texts}))
            continue
        for m in re.finditer(r'<img[^>]+src="([^"]+)"|<h[1-6][^>]*>(.*?)</h[1-6]>'
                             r'|<p(?![^>]*wp-caption-text)[^>]*>(.*?)</p>', ch, re.S):
            if m.group(1):
                src = full_img(m.group(1))
                if src and 'adkin_chat' not in src:
                    blocks.append(('photo', src))
            elif m.group(2) is not None:
                t = clean(m.group(2))
                if t:
                    blocks.append(('heading', t))
            else:
                t = clean(m.group(3))
                if len(t) > 1 and t != credit:
                    blocks.append(('text', t))
    if not credit and blocks and blocks[0][0] == 'text' and re.match(r'(Photo|Text|Interview|文|写真)', blocks[0][1], re.I):
        credit = blocks.pop(0)[1]
    return lead, credit, blocks


def chat_turn(t):
    # 写真がない話し手は、名前の頭文字を丸の中に置く
    icon = (f'    <figure class="chat__icon"><img src="../../{t["icon"]}" alt="" loading="lazy"></figure>\n'
            if t['icon'] else
            f'    <figure class="chat__icon chat__icon--initial" aria-hidden="true"><span>{esc((t["name"] or "?")[0])}</span></figure>\n')
    return (f'<div class="chat__turn chat__turn--{t["side"]}">\n'
            f'  <div class="chat__who">\n{icon}'
            f'    <p class="chat__name">{esc(t["name"] or "")}</p>\n'
            f'  </div>\n'
            f'  <div class="chat__bubble">\n' + '\n'.join(paras(x) for x in t['text']) + '\n  </div>\n</div>')


def ttl(a):
    """記事の題名（1行目）。空の記事は副題か URL の名前で代える"""
    for t in (a.get('title'), a.get('sub')):
        if t and t.strip():
            return t.strip().splitlines()[0]
    return urllib.parse.unquote(a['path'].split('/')[3])


HOST_ICON = 'wp-content/uploads/2022/11/970266_646707235351218_1860651977_n.jpg'
DASH = '−－-―—ー'


def _ends_sentence(t):
    return t.rstrip()[-1:] in '。！？!?」』）)'


def split_inline_speakers(blocks):
    """吹き出しの中に「質問＋改行＋MEGUMI：答え」がまとめて入っている記事を、話し手ごとの吹き出しに分け直す。
    行頭の「名前：」が記事の中で2回以上出てくる名前だけを話し手とみなし、名前のない行は聞き手（AK）の発言にする"""
    pre = re.compile(r'^([^\s：:、。「」]{1,15})[：:]\s*(.+)$', re.S)
    lines = lambda v: [ln.strip() for t in v['text'] for ln in t.split('\n') if ln.strip()]
    count = {}
    for k, v in blocks:
        if k == 'turn':
            for ln in lines(v):
                if (m := pre.match(ln)):
                    count[m.group(1)] = count.get(m.group(1), 0) + 1
    names = {n for n, c in count.items() if c >= 2}
    if not names:
        return blocks
    out = []
    for k, v in blocks:
        if k != 'turn' or not any((m := pre.match(ln)) and m.group(1) in names for ln in lines(v)):
            out.append((k, v))
            continue
        cur = None
        for ln in lines(v):
            m = pre.match(ln)
            if m and m.group(1) in names:
                who, ln = m.group(1), m.group(2)
            elif cur is None:
                who = 'AK'
            else:
                who = cur['name']
            if cur is None or who != cur['name']:
                host = who == 'AK'
                cur = {'side': 'host' if host else 'guest', 'icon': HOST_ICON if host else None, 'name': who, 'text': []}
                out.append(('turn', cur))
            cur['text'].append(ln)
    return out


def to_dialogue(blocks):
    """文字だけで書かれた対談（「瀬戸　〜」「那須川　〜」のように名前のあとに発言が続き、行ごとに段落が切れているもの）を、
    会話の形（turn）に組み直す。「−〜」で始まる見出しは聞き手の質問にする。名前の行が4つ未満の記事はそのまま返す"""
    blocks = split_inline_speakers(blocks)
    alias = {}
    for k, v in blocks:
        if k == 'text':
            m = re.match(r'^(\S{1,12}?)[（(]以下[：:]?\s*([^）)]+)[）)]\s*[　 ]', v)
            if m:
                alias[m.group(1)] = m.group(2).strip()
                alias[m.group(2).strip()] = m.group(2).strip()
    if not alias:
        return blocks
    names = sorted(alias, key=len, reverse=True)
    pat = re.compile(r'^(' + '|'.join(map(re.escape, names)) + r')(?:[（(]以下[：:]?\s*[^）)]+[）)])?[　 ]+(.+)$', re.S)
    if sum(1 for k, v in blocks if k == 'text' and pat.match(v)) < 4:
        return blocks
    def add(turn, text):
        # 行ごとに切れている文はつなぐ。前の行が文の終わりなら、新しい段落にする
        for ln in (x.strip() for x in text.split('\n')):
            if not ln:
                continue
            if turn['text'] and turn['text'][-1] and not _ends_sentence(turn['text'][-1]):
                turn['text'][-1] += ln
            else:
                turn['text'].append(ln)

    out, cur = [], None
    for k, v in blocks:
        if k == 'heading' and v[:1] in DASH:
            cur = {'side': 'host', 'icon': HOST_ICON, 'name': 'AK', 'text': [v.lstrip(DASH + ' 　')]}
            out.append(('turn', cur))
            continue
        if k == 'heading' and cur and cur['side'] == 'host' and out and out[-1][1] is cur:
            cur['text'][-1] += v          # 2行に分かれた質問の続き
            continue
        if k == 'text':
            m = pat.match(v)
            if m:
                cur = {'side': 'guest', 'icon': None, 'name': alias[m.group(1)], 'text': []}
                add(cur, m.group(2))
                out.append(('turn', cur))
                continue
            if cur and cur['side'] == 'guest' and out and out[-1][1] is cur:
                add(cur, v)
                continue
        cur = None
        out.append((k, v))
    return out


def page_post(a, design):
    lead, credit, blocks = parse_post(a)
    blocks = to_dialogue(blocks)
    photos = [v for k, v in blocks if k == 'photo']
    hero_img = a['img'] or (photos[0] if photos else 'wp-content/uploads/2026/08/PC.jpg')
    if photos and photos[0] == hero_img:
        blocks.remove(('photo', hero_img))
    body, n_photo, chat = [], 0, []

    def flush():
        if chat:
            body.append('<div class="chat">\n' + '\n'.join(chat) + '\n</div>')
            chat.clear()
    for kind, val in blocks:
        if kind == 'turn':
            chat.append(chat_turn(val))
            continue
        flush()
        if kind == 'heading':
            body.append(f'<h2 class="post-heading">{esc(val)}</h2>')
            n_photo = 0
        elif kind == 'photo':
            size = ['full', 'wide', 'column'][min(n_photo, 2)]
            body.append(f'<figure class="post-photo post-photo--{size}"><img src="../../{val}" alt="" loading="lazy"></figure>')
            n_photo += 1
        else:
            body.append(paras(val))
    flush()
    g = group_of(a)
    same = [x for x in arts if group_of(x) == g and x['img']]
    i = next((k for k, x in enumerate(same) if x['path'] == a['path']), None)
    older = same[i + 1] if i is not None and i + 1 < len(same) else None
    newer = same[i - 1] if i else None
    rel = [x for x in same if x['path'] != a['path']][:3]
    back_href, back_label = GROUP_LIST[g]
    cat = a['cat'] or 'ARTICLE'
    title = ttl(a)
    sub = (a['sub'] or '').splitlines()[0] if a['sub'] and a['sub'].strip() else ''
    lead_html = paras(lead, 'post-lead') if lead else ''
    credit_html = paras(re.sub(r'\n\s*\n', '\n', credit), 'post-credit') if credit else ''
    real_url = 'https://adventureking.jp/' + a['path'].replace('index.html', '')
    return f'''
  <article class="post post--article post--db">
    {post_hero(hero_img, cat, title, sub, a["date"])}
    <div class="post-layout container">
      <div class="post-body">
        {lead_html}
        <div class="post-meta">
          {credit_html}
          {share(real_url)}
        </div>
{chr(10).join(body)}
        <ul class="post-tags">
          <li><a href="{back_href}">#{esc(cat)}</a></li>
        </ul>
        {pager(older, newer, back_label, back_href)}
      </div>
      {side(design)}
    </div>
  </article>
  {buy_banner()}
  {related(rel, 'あわせて読みたい', 'rhythm')}
'''


def rebase(s):
    """b/ 直下の前提で書いたリンクを、b/posts/ の中から見た形に直す"""
    s = re.sub(r'(?<![\w-])((?:href|src|action)=")(?!https?:|#|/|mailto:|data:|javascript:)', r'\1../', s)
    return s.replace('="../posts/', '="')


def build_posts(design, head, pre, post, label):
    d = os.path.join(MOCK, 'posts')
    os.makedirs(d, exist_ok=True)
    for f in os.listdir(d):
        if f.endswith('.html'):
            os.remove(os.path.join(d, f))
    links = '<link rel="stylesheet" href="css/article.css">\n<link rel="stylesheet" href="css/chat.css">\n'
    h0 = head.replace(CSS_ANCHOR, CSS_ANCHOR + links)
    p0 = pre.replace('<body>', '<body class="page-article">', 1)
    n = 0
    for a in arts:
        path = unicodedata.normalize('NFC', a['path'])
        if path in SPECIAL:
            continue
        title = ttl(a)
        h = re.sub(r'<title>.*?</title>', f'<title>{esc(title)} | ADVENTURE KING</title>', h0)
        # 英語の本文：_build/en/<名前>.json（日本語 → 英語）があれば、その記事だけの辞書 shared/en/<名前>.js を読む
        name = POSTNAME[path][:-5]
        en = os.path.join(SCRATCH, 'en', name + '.json')
        try:
            en_map = json.load(open(en, encoding='utf-8')) if os.path.exists(en) else None
        except ValueError:
            en_map = None  # 書きかけの訳は使わない
        if en_map:
            os.makedirs(os.path.join(MOCK, 'shared', 'en'), exist_ok=True)
            open(os.path.join(MOCK, 'shared', 'en', name + '.js'), 'w', encoding='utf-8').write(
                'window.AK_EN_PAGE = ' + json.dumps(en_map, ensure_ascii=False) + ';\n')
            h = h.replace('<script src="../shared/js/lang.js"></script>',
                          f'<script src="../shared/en/{name}.js"></script>\n<script src="../shared/js/lang.js"></script>', 1)
        out = h + p0 + '<main>\n' + page_post(a, design) + '\n</main>' + post
        open(os.path.join(d, POSTNAME[path]), 'w', encoding='utf-8').write(to_root(rebase(optimize_html(out)), 1))
        n += 1
    print('wrote', design, f'posts/ x{n}')


SECTION_NO = {'INTERVIEW': '01', 'TRAVEL': '02', 'COLUMN': '03', 'VIDEO': '04', 'COVER': '06'}


def mag_opener(title, ja, count, img, contents, tabs_html, wide=False):
    """B案の一覧の扉：雑誌の特集の最初の見開き。
    左のページは写真を裁ち落としで、右のページは紙面（柱・大きなページ名・日本語・この号の中身・ノンブル）"""
    no = SECTION_NO.get(title, '')
    def row(i, c):
        # 記事は記事のページへ。連載（filter）は、下の一覧をその連載で絞り込んでから一覧まで下りる
        inner = (f'<span class="mag-open__no">{i + 1:02d}</span><span class="mag-open__item">{esc(c["label"])}</span>' +
                 (f'<span class="mag-open__meta">{esc(c["meta"])}</span>' if c.get("meta") else '') +
                 f'<svg class="mag-open__arrow" width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg>')
        if c.get('filter'):
            return f'            <li><button type="button" class="mag-open__link" data-filter-jump="{c["filter"]}">{inner}</button></li>'
        return f'            <li><a class="mag-open__link" href="{c["href"]}">{inner}</a></li>'
    rows = '\n'.join(row(i, c) for i, c in enumerate(contents[:4]))
    toc = (f'          <div class="mag-open__toc">\n            <p class="mag-open__toc-label">Latest</p>\n'
           f'            <ol>\n{rows}\n            </ol>\n          </div>\n') if rows else ''
    return f'''
  <section class="list-head list-head--mag">
    <div class="container">
      <div class="mag-open">
        <figure class="mag-open__photo{" mag-open__photo--wide" if wide else ""}"><img src="{img}" alt=""></figure>
        <div class="mag-open__page" style="--len: {len(title)}">
          <p class="mag-open__run"><span>ADVENTURE KING</span></p>
          <div class="mag-open__head">
            <h1 class="mag-open__title">{title}</h1>
          </div>
{toc}        </div>
      </div>
      <div class="list-head__bar">
        <ol class="breadcrumb"><li><a href="index.html">HOME</a></li><li>{title}</li></ol>{tabs_html}
      </div>
      <span id="list-top" class="list-top"></span>
    </div>
  </section>'''


def list_opener(title, count, media, tabs='', filter_tabs=False, contents=()):
    """一覧系のページの扉：写真とページ名、下にパンくずとタブ（filter_tabs なら、その場で絞り込むボタン）"""
    g = ' data-filter-group aria-label="絞り込み"' if filter_tabs else ''
    t = f'\n      <ul class="list-head__tabs"{g}>\n{tabs}\n      </ul>' if tabs else ''
    # ページ名の日本語と本数（扉で、ページ名の横に添える）
    ja = {'INTERVIEW': 'インタビュー', 'TRAVEL': '旅', 'COLUMN': 'コラム', 'VIDEO': '映像', 'COVER': '表紙', 'SEARCH': '検索'}.get(title, '')
    bits = (f'<span class="list-head__ja">{ja}</span>' if ja else '') + (f'<span class="list-head__count">{count}</span>' if count else '')
    meta = f'\n          <p class="list-head__meta">{bits}</p>' if bits else ''
    m = re.search(r'<img src="([^"]+)"', media or '')
    if DESIGN == 'b' and m:
        return mag_opener(title, ja, count, m.group(1), contents, t)
    return f'''
  <section class="list-head">
    <div class="container">
      <div class="list-head__opener{' list-head__opener--plain' if not media else ''}" style="--len: {len(title)}">
        {media}
        <div class="list-head__text">
          <h1 class="list-head__title">{title}</h1>{meta}
        </div>
      </div>
      <div class="list-head__bar">
        <ol class="breadcrumb"><li><a href="index.html">HOME</a></li><li>{title}</li></ol>{t}
      </div>
    </div>
  </section>'''


def page_list(design):
    items = [a for a in arts if a['cat'] == 'INTERVIEW' and a['img']]
    cards = [piece(a, pcls(design)) for a in items]
    if False:  # 両案とも MORE STORIES で9本ずつ出す（load-more.js）
        more = ('<nav class="pagination" aria-label="ページ">\n'
                '  <span class="pagination__item is-current" aria-current="page">1</span>\n'
                '  <a class="pagination__item" href="list.html">2</a>\n'
                '  <a class="pagination__item" href="list.html">3</a>\n'
                '  <span class="pagination__gap">…</span>\n'
                '  <a class="pagination__item" href="list.html">6</a>\n'
                f'  <a class="pagination__item pagination__item--next" href="list.html" aria-label="次のページ"><svg width="18" height="18" aria-hidden="true"><use href="#i-next"/></svg></a>\n'
                '</nav>')
    else:
        more = f'<button class="load-more" type="button" data-more>MORE STORIES{ARROW}</button>'
    head = list_opener('INTERVIEW', '63 Stories',
                       '<figure class="list-head__media"><img src="../../wp-content/uploads/2026/08/PC.jpg" alt=""></figure>',
                       '        <li><a href="list.html" aria-current="page">ALL</a></li>\n        <li><a href="list.html">unlimited</a></li>',
                       contents=[{'label': ttl(a), 'href': target(a['path']), 'meta': ''} for a in items[:4]])
    return head + f'''
  <section class="list-body">
    <div class="container">
      <div class="rhythm" data-more-list>
{chr(10).join(cards)}
      </div>
      {more}
    </div>
  </section>
'''


ABOUT_TEXT = None


def about_data():
    """about-us/index.html の本文（日本語部分）を段落ごとに取り出す"""
    s = open(os.path.join(ROOT, 'about-us/index.html'), encoding='utf-8').read()
    s = s[s.index('<main'):s.index('</main>')]
    ps = [clean(m.group(1)) for m in re.finditer(r'<p>(.*?)</p>', s, re.S)]
    ps = [p for p in ps if p and re.search(r'[ぁ-んァ-ン一-龥]', p)]
    # 先頭が「冒険の代名詞…」の段落。最後の3つが HISTORY
    start = next(i for i, p in enumerate(ps) if p.startswith('冒険の代名詞') or '冒険の代名詞' in p[:20])
    ja = ps[start:start + 6]
    history = [p for p in ps if re.match(r'\d{4}年', p)]
    return ja, history


def history_html(history):
    # 「2012年11月創刊 ...」「2018年6月、...」「2019年7月、...」を年月と本文に分ける
    out = []
    for h in history:
        m = re.match(r'(\d{4})年(\d{1,2})月[、]?\s*(.*)', h, re.S)
        y, mo, rest = m.group(1), m.group(2), m.group(3)
        out.append(f'<li class="history__item"><p class="history__date">{y}.{int(mo):02d}</p><div class="history__text">{paras(rest)}</div></li>')
    return '\n'.join(out)


def covers():
    files = []
    for dirpath, _, names in os.walk(os.path.join(ROOT, 'wp-content/uploads')):
        for n in names:
            files.append(os.path.relpath(os.path.join(dirpath, n), ROOT))
    order19 = ['191010_cover', '20190924_cover', '190918_cover', '190910_cover3', '20190827_gallery',
               '20190821_gallery', '20190816_gallery2', '20190806_gallery-1',
               'covergarally-20190726-zeebra_cover', '20190719-kubozuka_cover']
    y2019 = []
    for o in order19:
        y2019 += [f for f in files if os.path.basename(f).startswith(o + '-') and re.search(r'-\d+x300\.jpg$', f)]
    old = sorted([f for f in files if re.search(r'/2016/0[24]/1[3-6]\d\d-1-\d+x300\.jpg$', f)],
                 key=lambda f: os.path.basename(f), reverse=True)
    groups = [('2019', y2019)]
    for yy in ('16', '15', '14', '13'):
        g = [f for f in old if os.path.basename(f).startswith(yy)]
        if g:
            groups.append(('20' + yy, g))
    return groups


def page_about(design):
    ja, history = about_data()
    concept = paras(ja[0]) + '\n' + paras(ja[1])
    poem = '\n'.join(paras(x, 'message__line') for x in ja[2:5])
    motto = ja[5]
    # 表紙は横1列に並べる（自動では流さない。手で横に送って見る）
    files = [f for _, fs in covers() for f in fs]
    strip = '\n'.join(f'      <li><img src="../../{f}" alt="" loading="lazy" width="212" height="300"></li>' for f in files)
    return f'''
  <section class="about-hero">
    <div class="container">
      <p class="about-hero__label">ABOUT US</p>
      <img class="about-hero__logo" src="../../wp-content/themes/advking/img/logo.png" alt="ADVENTURE KING" width="849" height="153">
      <h1 class="about-hero__motto">{esc(motto)}</h1>
    </div>
  </section>
  <section class="about-block">
    <div class="container about-block__inner">
      <h2 class="about-block__label">CONCEPT</h2>
      <div class="about-block__body">{concept}</div>
    </div>
  </section>
  <section class="about-block about-block--message">
    <div class="container about-block__inner">
      <h2 class="about-block__label">MESSAGE</h2>
      <div class="about-block__body message">{poem}</div>
    </div>
  </section>
  <section class="about-block">
    <div class="container about-block__inner">
      <h2 class="about-block__label">HISTORY</h2>
      <ol class="about-block__body history">
{history_html(history)}
      </ol>
    </div>
  </section>
  <section class="about-covers">
    <div class="about-covers__flow">
      <ul class="about-covers__track">
{strip}
      </ul>
    </div>
    <div class="container"><a class="about-covers__link" href="backnumber.html">BACK NUMBER{ARROW}</a></div>
  </section>
'''


def page_backnumber(design):
    blocks = []
    for year, files in covers():
        lis = '\n'.join(f'<li><span class="cover-item"><img src="../../{f}" alt="{year}年の表紙" loading="lazy" width="212" height="300"></span></li>' for f in files)
        blocks.append(f'<section class="bn-year"><h2 class="bn-year__title">{year}</h2><ul class="bn-grid">\n{lis}\n</ul></section>')
    total = sum(len(f) for _, f in covers())
    strip = ''.join(f'<li><img src="../../{f}" alt="" width="212" height="300"></li>' for f in [x for _, fs in covers() for x in fs][:12])
    head = list_opener('COVER', '', '')  # 表紙は下の一覧で見せるので、扉は文字だけ
    store = '\n'.join(
        f'<li><a class="store-item" href="https://akbooks.base.shop/items/{no}"{BUY_ATTR}>'
        + (f'<span class="store-item__cover store-item__cover--double">'  # 手前は Yuko Sumida Jackson の表紙、奥に Kenji Sakaguchi
           f'<span class="store-item__sheet"><img src="../shared/img/store/{no}.jpg" alt="{issue} の表紙（Yuko Sumida Jackson）" loading="lazy" width="640" height="903"></span>'
           f'<span class="store-item__sheet issue-cover"><img class="issue-cover__photo" src="../../{ISSUE["cover"]}" alt="{issue} のもう1つの表紙（{ISSUE["name"]}）" loading="lazy">'
           f'<img class="issue-cover__logo" src="../../wp-content/themes/advking/img/logo.png" alt="" width="849" height="153">'
           f'<span class="issue-cover__name">{esc(ISSUE["name"])}</span></span></span>'
           if no == ISSUE['buy'].rsplit('/', 1)[-1] else
           f'<span class="store-item__cover"><img src="../shared/img/store/{no}.jpg" alt="{issue} の表紙" loading="lazy" width="640" height="903"></span>')
        + f'<span class="store-item__no">{issue}</span><span class="store-item__season">{season}</span>'
        + ('<span class="store-item__name">Double Cover</span>' if no == ISSUE['buy'].rsplit('/', 1)[-1] else '')
        + (f'<span class="store-item__name">{name}</span>' if name else '')
        + '<span class="store-item__buy">Buy Now</span></a></li>'
        for no, issue, season, name in STORE_ISSUES)
    return head + f'''
  <section class="list-body">
    <div class="container">
      <section class="bn-store" aria-labelledby="bn-store-title">
        <div class="bn-buy"><h2 class="bn-buy__title" id="bn-store-title"><span class="bn-buy__en">On Sale</span></h2><p class="bn-buy__links"><a class="bn-buy__link bn-buy__link--line" href="{ISSUE['amazon']}"{BUY_ATTR}>Amazon</a><a class="bn-buy__link" href="{ISSUE['shop']}"{BUY_ATTR}>Online Store<svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a></p></div>
        <ul class="bn-grid bn-grid--store">
{store}
        </ul>
      </section>
{chr(10).join(blocks)}
    </div>
  </section>
'''


# ------------------------------------------------------------------
# トップページ（雑誌の誌面のように、段ごとに組み方と余白を変える）
# ------------------------------------------------------------------
KEEP_JA = {'声が物語る、あなたの知らない世界。'}


def ed_head(num, title, ja, more=None, more_label='View all', mod='', hid=''):
    m = f'<a class="ed-head__more" href="{more}">{more_label}</a>' if more else ''
    i = f' id="{hid}"' if hid else ''
    return (f'<header class="ed-head {mod}">'
            f'<h2 class="ed-head__title"{i}>{title}</h2>'
            + (f'<p class="ed-head__ja">{ja}</p>' if ja in KEEP_JA else '') + f'{m}</header>')


def a_of(path):
    return BYPATH[unicodedata.normalize('NFC', path)]


def label_of(a):
    return {'ADVENTURE JAPAN': 'Adventure Japan', 'OVERSEAS': 'Overseas', 'DOMESTIC': 'Domestic',
            'INTERVIEW': 'Interview', 'TRAVEL': 'Travel', 'COLUMN': 'Column'}.get(a['cat'], a['cat'].title())


def piece(a, cls='piece', title=None, sub=None, label=None, img=None, img_cls='', date=True, catch=None, attrs=''):
    t = title or ttl(a)
    s = a['sub'].splitlines()[0] if sub is None and a.get('sub') else (sub or '')
    ic = f' class="{img_cls}"' if img_cls else ''
    d = ''  # 日付は出さない（古い記事が古く見えないように）
    sub_html = f'<p class="piece__sub">{esc(s)}</p>' if s else ''
    return (f'<a class="{cls}" href="{target(a["path"])}"{attrs}>\n'
            f'  <figure class="piece__media"><img{ic} src="../../{img or a["img"]}" alt="" loading="lazy"></figure>\n'
            + (f'  <p class="piece__catch">{esc(catch)}</p>\n' if catch else '') +
            f'  <div class="piece__cap"><p class="piece__meta"><span>{esc(label or label_of(a))}</span>{d}</p>'
            f'<h3 class="piece__title">{esc(t)}</h3>{sub_html}</div>\n'
            f'</a>')


def index_item(no, href, name, catch, img, series=None):
    s = f'<span class="index-list__series">{esc(series)}</span>' if series else ''
    return (f'<li><a class="index-list__item" href="{href}">'
            f'{s}'
            f'<span class="index-list__name">{esc(name)}</span>'
            f'<span class="index-list__catch">{esc(catch)}</span>'
            f'<span class="index-list__thumb"><img src="../../{img}" alt="" loading="lazy"></span>'
            f'</a></li>')


def pcls(design, extra=''):
    """両案とも写真の上に文字（ADVENTURE KING らしさ）"""
    return 'piece rhythm__item piece--overlay' + (' ' + extra if extra else '')


VOICE_SITE = 'https://voices.adventureking.jp/'


def _voice_guests():
    """voices.adventureking.jp の全エピソード（_build/voices.json）を、出演者ごとにまとめる（新しい順）"""
    raw = json.load(open(os.path.join(SCRATCH, 'voices.json'), encoding='utf-8'))
    guests, order = {}, []
    for v in raw:
        key = re.sub(r'_\d+$', '', v['slug'])
        ja, _, en = [x.strip() for x in v['speaker'].partition('｜')]
        role = v['role'].replace('　', ' ').strip()
        if v['slug'] == 'inoran':  # サイトでは「LUNA SEA｜INORAN」。名前と所属を入れ替える
            ja, en, role = 'INORAN', '', 'LUNA SEA｜' + role
        if en.replace(' ', '').lower() == ja.replace(' ', '').lower():
            en = ''
        title = re.sub(r'^#\d+\s*', '', v['title'])
        ep = {'slug': v['slug'], 'date': v['date'], 'title': title, 'audio': v['audio'],
              'no': (re.match(r'^#(\d+)', v['title']) or [None, None])[1]}
        if key not in guests:
            guests[key] = dict(key=key, ja=ja, en=en, role=role, profile=v['profile'], url=v['url'],
                               img=v['img'], photos=v['photos'], eps=[])
            order.append(key)
        guests[key]['eps'].append(ep)
    for g in guests.values():
        g['eps'].sort(key=lambda e: (e['no'] or '0', e['date']))
        # ADVENTURE KING 本誌で、その人が出ている記事（タイトル・副題に名前／本文に日本語のフルネームが2回以上／英語名が5回以上）
        g['arts'] = _voice_articles(g)
    return [guests[k] for k in order]


_BODY = {}


def _norm(s):
    return re.sub(r'[\s　・]', '', s or '').lower()


def _voice_articles(g):
    ja, en = _norm(g['ja']), _norm(g['en'])
    rev = _norm(' '.join(g['en'].split()[::-1]))
    en_keys = {k for k in (en, rev) if k} | ({ja} if not re.search(r'[^\x00-\x7f]', g['ja']) else set())
    ja_keys = {ja} if re.search(r'[^\x00-\x7f]', g['ja']) else set()
    if g['key'] == 'igawamototaka':
        en_keys.add('mototakaikawa')
    out = []
    for a in arts:
        if not a['img']:
            continue
        if a['path'] not in _BODY:
            try:
                h = open(os.path.join(ROOT, unicodedata.normalize('NFC', a['path'])), encoding='utf-8').read()
                i = h.find('entry-content')
                _BODY[a['path']] = _norm(re.sub(r'<[^>]+>', '', h[i:h.find('entry-footer', i)]))
            except OSError:
                _BODY[a['path']] = ''
        t, body = _norm(a['title']) + _norm(a['sub']), _BODY[a['path']]
        if (any(k in t for k in ja_keys | en_keys)
                or sum(body.count(k) for k in ja_keys) >= 2
                or sum(body.count(k) for k in en_keys) >= 5):
            out.append(a)
    return out


VOICES = _voice_guests()


def voice_name(g):
    return g['ja']


def section_voice():
    """VOICE：出演者全員の丸い写真を、止まらずに横へ流し続ける（つなぎ目なくループさせるため、同じ並びを2回書く）。
    乗せると止まる。押すとその人のページへ。トップでは音声は流さない"""
    def items(dup):
        hide = ' aria-hidden="true"' if dup else ''
        tab = ' tabindex="-1"' if dup else ''
        return '\n'.join(
            f'          <li{hide}><a class="voice-guest" href="voice-{g["key"]}.html"{tab}>'
            f'<span class="voice-guest__photo"><img src="{esc(g["img"])}" alt="" loading="lazy"></span>'
            f'<span class="voice-guest__name">{esc(g["ja"])}</span></a></li>'
            for g in VOICES)
    return f'''
  <section class="ed-section ed-section--voice" id="voice" aria-labelledby="voice-title">
    <div class="container">
      <header class="voice-head">
        <h2 class="voice-head__title" id="voice-title">Voice</h2>
        <p class="voice-head__copy"><span>声が物語る、</span><span>あなたの知らない世界。</span></p>
      </header>
    </div>
    <div class="voice-flow">
      <ul class="voice-flow__track">
{items(False)}
{items(True)}
      </ul>
    </div>
    <div class="container">
      <p class="voice__more"><a class="text-link" href="{VOICE_SITE}" target="_blank" rel="noopener">voices.adventureking.jp</a></p>
    </div>
  </section>'''


def page_voice_guest(g):
    """VOICE の出演者のページ：写真とプロフィール、声の全エピソード（押すとその場で聴ける）、本誌に出た記事、ほかの出演者"""
    def build_page(design):
        eps = '\n'.join(
            # 大きな再生ボタンと題。波形を押すとその位置へ。再生中は画面の下に小さなプレーヤーが残る（voice-player.js）
            f'            <li class="vg-ep" data-ep>'
            f'<button class="vg-ep__play" type="button" data-audio="{esc(e["audio"])}" aria-pressed="false" aria-label="{esc(e["title"])} を再生">'
            f'<span class="vg-ep__icon" aria-hidden="true"><svg class="vg-ep__i-play" width="16" height="16" viewBox="0 0 12 12"><path d="M2 1l9 5-9 5z" fill="currentColor"/></svg>'
            f'<svg class="vg-ep__i-pause" width="16" height="16" viewBox="0 0 12 12"><path d="M2 1h3v10H2zM7 1h3v10H7z" fill="currentColor"/></svg></span></button>'
            f'<div class="vg-ep__body"><p class="vg-ep__meta"><span class="vg-ep__no">{("#" + e["no"]) if e["no"] else "Episode"}</span>'
            f'<span class="vg-ep__now" aria-hidden="true"><i></i><i></i><i></i>Now Playing</span></p>'
            f'<p class="vg-ep__title">{esc(e["title"])}</p>'
            f'<div class="vg-ep__wave" data-audio-wave role="slider" tabindex="0" aria-label="再生位置" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>'
            f'<p class="vg-ep__foot"><span data-audio-time>0:00</span><span data-audio-dur>Listen</span></p></div></li>'
            for e in g['eps'])
        photos = '\n'.join(f'          <li><img src="{esc(u)}" alt="" loading="lazy"></li>' for u in g['photos'][1:])
        cards = '\n'.join(piece(a, pcls(design)) for a in g['arts'])
        art_sec = f'''
  <section class="vg-section">
    <div class="container">
      <header class="vg-section__head"><h2 class="vg-section__title">Stories</h2><p class="vg-section__ja">ADVENTURE KING 本誌の記事</p></header>
      <div class="rhythm">
{cards}
      </div>
    </div>
  </section>''' if g['arts'] else ''
        others = '\n'.join(
            f'          <li><a class="voice-guest" href="voice-{o["key"]}.html">'
            f'<span class="voice-guest__photo"><img src="{esc(o["img"])}" alt="" loading="lazy"></span>'
            f'<span class="voice-guest__name">{esc(o["ja"])}</span></a></li>'
            for o in [VOICES[(VOICES.index(g) + k) % len(VOICES)] for k in range(1, 7)])
        link = (f'<p class="vg-profile__url"><a class="text-link" href="{esc(g["url"])}" target="_blank" rel="noopener">'
                f'{esc(re.sub(r"^https?://(www\.)?", "", g["url"]).rstrip("/"))}</a></p>') if g['url'] else ''
        return f'''
  <section class="vg-hero">
    <div class="container">
      <ol class="breadcrumb"><li><a href="index.html">HOME</a></li><li><a href="index.html#voice">VOICE</a></li><li aria-current="page">{esc(g["ja"])}</li></ol>
      <div class="vg-hero__inner">
        <figure class="vg-hero__photo"><img src="{esc(g["img"])}" alt="{esc(g["ja"])}"></figure>
        <div class="vg-hero__text">
          <p class="vg-hero__label"><span class="vg-hero__en-label">Voice</span></p>
          <h1 class="vg-hero__name">{esc(g["ja"])}</h1>
          {f'<p class="vg-hero__en">{esc(g["en"])}</p>' if g["en"] else ''}
          <p class="vg-hero__role">{esc(g["role"])}</p>
          <div class="vg-voices">
            <h2 class="vg-voices__head">Episodes</h2>
            <ol class="vg-eps">
{eps}
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="vg-section vg-profile">
    <div class="container">
      <header class="vg-section__head"><h2 class="vg-section__title">Profile</h2><p class="vg-section__ja">プロフィール</p></header>
      <div class="vg-profile__body">
        <p class="vg-profile__text">{esc(g["profile"])}</p>
        {link}
      </div>
      {f'<ul class="vg-photos">{chr(10)}{photos}{chr(10)}      </ul>' if photos else ''}
    </div>
  </section>
{art_sec}
  <section class="vg-section vg-others">
    <div class="container">
      <header class="vg-section__head"><h2 class="vg-section__title">Other Voices</h2><p class="vg-section__ja">ほかの出演者</p></header>
      <ul class="voice-guests voice-guests--others">
{others}
      </ul>
      <p class="vg-others__more"><a class="text-link" href="index.html#voice">All Voices</a></p>
    </div>
  </section>'''
    return build_page


def section_video():
    """VIDEO：縦長のサムネイルを自動で横に流し続ける。押すとポップアップで再生（現行サイトと同じ動き）。
    つなぎ目なくループさせるため、同じ並びを2回書く"""
    # 本番の front-page.php と同じ：VIDEO ページと同じ並びの新しい10本（写真は記事の写真、なければ YouTube のサムネイル）
    home = {v['id']: v['img'] for v in json.load(open(os.path.join(SCRATCH, 'home_videos.json'), encoding='utf-8'))}
    vids = []
    for v in video_items(10):
        a = BYPATH.get(unicodedata.normalize('NFC', v['path'])) if v['path'] else None
        img = home.get(v['id']) or (a or {}).get('img')
        vids.append({'id': v['id'], 'title': v['title'], 'path': v['path'],
                     'img': ('../../' + img) if img else f'https://i.ytimg.com/vi/{v["id"]}/hqdefault.jpg'})
    def items(dup):
        hide = ' aria-hidden="true"' if dup else ''
        tab = ' tabindex="-1"' if dup else ''
        return '\n'.join(
            f'        <li{hide}><button type="button" class="video-thumb" data-modal-video data-yt="{v["id"]}"{tab}'
            f' data-title="{esc(v["title"])}"' + (f' data-href="{target(v["path"])}"' if v['path'] else '') + '>'
            f'<span class="video-thumb__media"><img src="{v["img"]}" alt="" loading="lazy"'
            ' onload="if(this.naturalWidth>this.naturalHeight)this.parentNode.classList.add(\'video-thumb__media--wide\')">'
            f'<span class="video-thumb__tag" aria-hidden="true">Play</span></span>'
            f'<span class="video-thumb__title">{esc(v["title"])}</span></button></li>'
            for v in vids)
    return f'''
  <section class="ed-section ed-section--video" id="video" aria-labelledby="video-title">
    <div class="container">
      {ed_head('', 'Video', '映像', 'video.html', mod='ed-head--rule', hid='video-title')}
    </div>
    <div class="carousel carousel--flow" data-carousel>
      <ul class="carousel__track">
{items(False)}
{items(True)}
      </ul>
      <span class="carousel__cursor" aria-hidden="true">Play</span>
    </div>
  </section>'''


def section_cover():
    """バックナンバー：表紙を横1列に並べる（自動では流さない。手で横に送るか、左右の矢印で送る）"""
    files = [f for _, fs in covers() for f in fs]
    def items(dup):
        hide = ' aria-hidden="true"' if dup else ''
        tab = ' tabindex="-1"' if dup else ''
        return '\n'.join(
            f'        <li{hide}><a class="cover-item" href="backnumber.html"{tab}><img src="../../{f}" alt="{"" if dup else "バックナンバーの表紙"}" loading="lazy" width="212" height="300"></a></li>'
            for f in files)
    return f'''
  <section class="ed-section ed-section--cover" id="cover" aria-labelledby="cover-title">
    <div class="container">
      {ed_head('07', 'Back Number', 'バックナンバー', 'backnumber.html', mod='ed-head--rule', hid='cover-title')}
    </div>
    <div class="cover-rail" data-carousel data-carousel-step="page">
      <div class="marquee" data-carousel-track>
        <ul class="marquee__track">
{items(False)}
        </ul>
      </div>
      <button class="cover-rail__arrow cover-rail__arrow--prev" type="button" data-carousel-prev aria-label="前の表紙へ"><svg width="20" height="20" aria-hidden="true"><use href="#i-prev"/></svg></button>
      <button class="cover-rail__arrow cover-rail__arrow--next" type="button" data-carousel-next aria-label="次の表紙へ"><svg width="20" height="20" aria-hidden="true"><use href="#i-next"/></svg></button>
    </div>
  </section>'''


def section_connect():
    return '''
  <section class="ed-section ed-section--connect" aria-label="SNS">
    <div class="container connect">
      <ul class="connect__sns">
        <li><a href="https://www.instagram.com/adventureking_jp/" target="_blank" rel="noopener" aria-label="Instagram"><svg width="28" height="28" aria-hidden="true"><use href="#i-instagram"/></svg></a></li>
        <li><a href="https://www.youtube.com/channel/UC0tFvjxtskreGS7ZfneQlaQ" target="_blank" rel="noopener" aria-label="YouTube"><svg width="28" height="28" aria-hidden="true"><use href="#i-youtube"/></svg></a></li>
        <li><a href="https://www.facebook.com/adventurekingjpn/" target="_blank" rel="noopener" aria-label="Facebook"><svg width="28" height="28" aria-hidden="true"><use href="#i-facebook"/></svg></a></li>
        <li><a href="https://twitter.com/AdventureKingJP" target="_blank" rel="noopener" aria-label="X"><svg width="28" height="28" aria-hidden="true"><use href="#i-x"/></svg></a></li>
      </ul>
    </div>
  </section>'''


TOC = [
    ('Cover Story', '2026/08/16/kenji-sakaguchi/index.html', 'Kenji Sakaguchi', '知行合一な冒険野郎'),
    ('Interview', '2025/11/18/megumi/index.html', 'MEGUMI', '進取果敢な女侍'),
    ('Special Interview', '2025/11/16/inoran-3/index.html', 'INORAN', '過去・今・未来'),
    ('Travel', '2026/01/09/gastronomy-in-madrid-vol-1/index.html', 'Gastronomy in Madrid', '市場という名の美食空間'),
    ('Overseas', '2025/11/18/laurent-perrier-tales-of-grand-siecle/index.html', 'Laurent-Perrier', 'Tales of Grand Siècle'),
]


HERO_SLIDES = [
    ('Cover Story', '2026/08/16/kenji-sakaguchi/index.html', 'Kenji Sakaguchi', '知行合一な冒険野郎', ''),
    ('Interview', '2025/11/18/megumi/index.html', 'MEGUMI', '進取果敢な女侍', 'obj-48'),
    ('Travel', '2026/01/09/gastronomy-in-madrid-vol-1/index.html', 'Gastronomy in Madrid', '市場という名の美食空間', ''),
    ('Special Interview', '2025/11/16/inoran-3/index.html', 'INORAN', '過去・今・未来', 'obj-60'),
    ('Overseas', '2025/11/18/laurent-perrier-tales-of-grand-siecle/index.html', 'Laurent-Perrier', 'Tales of Grand Siècle', ''),
]


def latest_slide():
    """上部に出す1本（Topic）：記事データベースでいちばん新しい記事"""
    a = next(x for x in arts if x['img'])
    sub = (a['sub'] or '').splitlines()[0] if a['sub'] and a['sub'].strip() else ''
    return [('Topics', a['path'], ttl(a), sub, '')]


def hero_b():
    """B案：Topic（最新の記事）を1本、大きな写真で見せる（切り替えない。読み込み時にゆっくり寄るだけ）"""
    slides, texts, bars = [], [], []
    for i, (label, path, title, sub, ic) in enumerate(latest_slide()):
        a = a_of(path)
        href = target(path)
        on = i == 0
        act = ' is-active' if on else ''
        hid = 'false' if on else 'true'
        tab = '' if on else ' tabindex="-1"'
        cls = f' class="{ic}"' if ic else ''
        load = '' if on else ' loading="lazy"'
        slides.append(f'        <a class="top-hero__slide{act}" href="{href}" data-slide aria-hidden="{hid}"{tab}>'
                      f'<img{cls} src="../../{a["img"]}" alt=""{load}></a>')
        texts.append(f'        <a class="top-hero__text{act}" href="{href}" data-slide-text aria-hidden="{hid}"{tab}>'
                     f'<span class="top-hero__label">{esc(label)}</span>'
                     f'<span class="top-hero__title">{esc(title)}</span>'
                     f'<span class="top-hero__sub">{esc(sub)}</span></a>')
        bars.append(f'          <li><button type="button" data-hero-go="{i}" aria-label="{i + 1}枚目：{esc(title)}"'
                    f' aria-current="{str(on).lower()}"><span></span></button></li>')
    return f'''
    <section class="top-hero top-hero--still" aria-label="トピック">
      <h1 class="visually-hidden">ADVENTURE KING</h1>
      <div class="top-hero__stage">
{chr(10).join(slides)}
      </div>
      <div class="top-hero__cap">
        <div class="top-hero__texts">
{chr(10).join(texts)}
        </div>
      </div>
    </section>'''


def side_b():
    """B案：右の列。最新号のバナー・ランキング・SNS。左が流れている間、画面に止まる（sticky-side.js）"""
    ranks = '\n'.join(
        f'          <li><a class="top-rank__item" href="{target(r["path"])}">'
        f'<span class="top-rank__no">{i:02d}</span>'
        f'<span class="top-rank__thumb"><img src="../../{r["img"]}" alt="" loading="lazy"></span>'
        f'<span class="top-rank__title">{esc(r["title"])}</span></a></li>'
        for i, r in enumerate(RANKING, 1))
    sns = re.search(r'<ul class="connect__sns">(.*?)</ul>', section_connect(), re.S).group(1)
    return f'''
    <aside class="top-side" aria-label="最新号とランキング">
      <div class="top-side__inner" data-sticky-side>
        <section class="issue-banner" aria-labelledby="issue-banner-title">
          <p class="issue-banner__label"><span class="issue-banner__en">Now on Sale</span><span>最新号 発売中</span></p>
          <a class="issue-banner__cover issue-cover" href="interview.html">
            <img class="issue-cover__photo" src="../../wp-content/uploads/2026/08/PC.jpg" alt="最新号の表紙">
            <img class="issue-cover__logo" src="../../wp-content/themes/advking/img/logo.png" alt="" width="849" height="153">
            <span class="issue-cover__name">Kenji Sakaguchi</span>
          </a>
          <div class="issue-banner__text">
            <h2 class="issue-banner__title" id="issue-banner-title">Kenji Sakaguchi</h2>
            <p class="issue-banner__sub">知行合一な冒険野郎</p>
            <p class="issue-banner__links"><a class="issue-banner__btn" href="interview.html">Cover Story</a><a class="issue-banner__btn issue-banner__btn--line" href="backnumber.html">Back Number</a></p>
          </div>
        </section>
        <section class="top-rank" aria-labelledby="top-rank-title">
          <h2 class="top-rank__head" id="top-rank-title">Ranking</h2>
          <ol class="top-rank__list">
{ranks}
          </ol>
        </section>
        <ul class="top-side__sns">{sns}</ul>
      </div>
    </aside>'''


def section_latest_b():
    """B案の LATEST：INTERVIEW・TRAVEL・COLUMN それぞれの最新を並べる"""
    groups = [('interview', 'Interview', 'list.html'), ('travel', 'Travel', 'travel.html'), ('column', 'Column', 'column.html')]
    cols = []
    for g, name, href in groups:
        items = [a for a in arts if group_of(a) == g and a['img']][:3]
        first, rest = items[0], items[1:]
        sub = (first['sub'] or '').splitlines()[0] if first['sub'] else ''
        more = '\n'.join(
            f'            <li><a class="latest-cat__row" href="{target(a["path"])}">'
            f'<span>{esc(ttl(a))}</span></a></li>' for a in rest)
        cols.append(f'''
        <div class="latest-cat">
          <p class="latest-cat__head"><a href="{href}">{name}<svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
          <a class="latest-cat__lead" href="{target(first["path"])}">
            <figure class="latest-cat__media"><img src="../../{first["img"]}" alt="" loading="lazy"></figure>
            <span class="latest-cat__title">{esc(ttl(first))}</span>
            <span class="latest-cat__sub">{esc(sub)}</span>
          </a>
          <ul class="latest-cat__list">
{more}
          </ul>
        </div>''')
    return f'''
  <section class="ed-section ed-section--latest" id="latest" aria-labelledby="latest-title">
    <div class="container">
      {ed_head('01', 'Topics', 'トピックス', mod='ed-head--rule', hid='latest-title')}
      <div class="latest-cats">{''.join(cols)}
      </div>
    </div>
  </section>'''


LATEST_SLIDES = [
    # (カテゴリ, 日本語, 一覧ページ)
    ('interview', 'Interview', 'インタビュー', 'list.html'),
    ('travel', 'Travel', '旅', 'travel.html'),
    ('column', 'Column', 'コラム・連載', 'column.html'),
]


def section_latest_slide_b():
    """B案の LATEST：OCEANS の SPECIAL のように、カテゴリごとに切り替わる（latest-slide.js）。
    背景はそのカテゴリの最新記事の写真で、右から左へ拭うように替わる。右の枠にカテゴリ名と左右の矢印、
    その下にカテゴリの最新3本が右から順に滑り込む。5秒ごとに次のカテゴリへ。カーソルを乗せている間は止まる"""
    bgs, titles, sets = [], [], []
    for i, (g, en, ja, href) in enumerate(LATEST_SLIDES):
        items = [a for a in arts if a['img'] and group_of(a) == g][:3]
        # 背景は大きく見せるので、新しい記事のうち元の写真が十分大きい（幅1200px以上）ものを選ぶ
        recent = [a for a in arts if a['img'] and group_of(a) == g][:8]
        bg = next((a['img'] for a in recent if (img_width(os.path.join(ROOT, a['img'])) or 0) >= 1200), items[0]['img'])
        on = ' is-on' if i == 0 else ''
        act = ' is-active' if i == 0 else ''
        hid = 'false' if i == 0 else 'true'
        tab = '' if i == 0 else ' tabindex="-1"'
        # PC では写真を画面に固定して見せる（OCEANS の SPECIAL と同じ background-attachment: fixed）。スマホは img のまま
        bw, bh = img_size(os.path.join(ROOT, bg))
        ratio = f'{bw / bh:.4f}' if bw and bh else '1.5'
        bgs.append(f'        <li class="lslide__bg-item{on}" style="background-image: url(\'../../{bg}\'); --ratio: {ratio}"><img src="../../{bg}" alt="" loading="lazy"></li>')
        titles.append(f'            <li class="lslide__title{act}" aria-hidden="{hid}"><span class="lslide__en">{en}</span>'
                      f'<span class="lslide__ja">{ja}</span></li>')
        rows = '\n'.join(
            f'              <li><a class="lslide-article" href="{target(a["path"])}"{tab}>'
            f'<span class="lslide-article__thumb"><img src="../../{a["img"]}" alt="" loading="lazy"></span>'
            f'<span class="lslide-article__text"><span class="lslide-article__title">{esc(ttl(a))}</span>'
            f'<span class="lslide-article__meta">{esc(label_of(a))}</span></span></a></li>'
            for a in items)
        sets.append(f'            <div class="lslide__set{act}" aria-hidden="{hid}">\n'
                    f'              <ul>\n{rows}\n              </ul>\n'
                    f'              <a class="lslide__more" href="{href}"{tab}>{en} をすべて見る<svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a>\n'
                    f'            </div>')
    return f"""
  <section class="ed-section ed-section--latest" id="latest" aria-labelledby="latest-title">
    <div class="container">
      <div class="lslide" aria-roledescription="carousel" aria-label="カテゴリごとの新着" data-lslide>
        <ul class="lslide__bg" aria-hidden="true">
{chr(10).join(bgs)}
        </ul>
        <h2 class="lslide__name" id="latest-title">Topics</h2>
        <div class="lslide__panel">
          <div class="lslide__head">
            <button class="lslide__arrow lslide__arrow--prev" type="button" data-lslide-prev aria-label="前のカテゴリ"><svg width="20" height="20" aria-hidden="true"><use href="#i-prev"/></svg></button>
            <ul class="lslide__titles" aria-live="polite">
{chr(10).join(titles)}
            </ul>
            <button class="lslide__arrow lslide__arrow--next" type="button" data-lslide-next aria-label="次のカテゴリ"><svg width="20" height="20" aria-hidden="true"><use href="#i-next"/></svg></button>
          </div>
          <div class="lslide__sets">
{chr(10).join(sets)}
          </div>
          <p class="lslide__count"><span data-lslide-current>01</span> / {len(LATEST_SLIDES):02d}<span class="lslide__bar" aria-hidden="true"><span></span></span></p>
        </div>
      </div>
    </div>
  </section>"""


def issue_banner_b():
    """B案：上部の写真の右に置く、最新号のバナー"""
    return '''
    <aside class="issue-banner" aria-labelledby="issue-banner-title">
      <p class="issue-banner__label"><span class="issue-banner__en">Now on Sale</span><span>最新号 発売中</span></p>
      <a class="issue-banner__cover issue-cover" href="interview.html">
        <img class="issue-cover__photo" src="../../wp-content/uploads/2026/08/PC.jpg" alt="最新号の表紙">
        <img class="issue-cover__logo" src="../../wp-content/themes/advking/img/logo.png" alt="" width="849" height="153">
        <span class="issue-cover__name">Kenji Sakaguchi</span>
      </a>
      <div class="issue-banner__text">
        <h2 class="issue-banner__title" id="issue-banner-title">Kenji Sakaguchi</h2>
        <p class="issue-banner__sub">知行合一な冒険野郎</p>
        <p class="issue-banner__links"><a class="issue-banner__btn" href="interview.html">Cover Story</a><a class="issue-banner__btn issue-banner__btn--line" href="backnumber.html">Back Number</a></p>
      </div>
    </aside>'''


# ------------------------------------------------------------------
# お知らせ：冒頭（hero）のすぐ下に出す帯。ふだんは出さない
# ・NOTICE['show'] を True にすると表示する（文言・日付・リンク先もここで変える）
# ・False のときも見本は hidden で書き出しておき、URL の末尾に ?notice を付けたときだけ見える（確認用。notice.js）
# ------------------------------------------------------------------
NOTICE = {
    'show': True,
    'date': '2026-11-20',
    'text': '最新号 Kenji Sakaguchi 号、全国の書店にて発売中。',
    'href': 'interview.html',
    'more': 'Read more',
}


def notice_bar():
    n = NOTICE
    hidden = '' if n['show'] else ' hidden'
    return f'''
  <aside class="notice" aria-label="お知らせ" data-notice{hidden}>
    <div class="notice__inner">
      <p class="notice__label"><span class="notice__en">Information</span><span>お知らせ</span></p>
      <time class="notice__date" datetime="{n["date"]}">{n["date"].replace("-", ".")}</time>
      <a class="notice__text" href="{n["href"]}">{esc(n["text"])}<span class="notice__more">{esc(n["more"])}<svg width="14" height="14" aria-hidden="true"><use href="#i-arrow"/></svg></span></a>
    </div>
  </aside>'''


def hero_issue_b():
    """B案の冒頭：最新号の雑誌そのものを見せる。表紙を1冊だけ大きく立て、右に号の案内"""
    href = target('2026/08/16/kenji-sakaguchi/index.html')
    logo = '<img class="issue-cover__logo" src="../../wp-content/themes/advking/img/logo.png" alt="" width="849" height="153">'
    return f'''
  <section class="mag-hero" aria-labelledby="mag-hero-title">
    <h1 class="visually-hidden">ADVENTURE KING</h1>
    <div class="mag-hero__inner">
      <div class="mag-hero__stage">
        <a class="mag-hero__cover issue-cover" href="{href}">
          <img class="issue-cover__photo" src="../../wp-content/uploads/2026/08/web1.jpg" alt="最新号の表紙（Kenji Sakaguchi）" fetchpriority="high">
          {logo}
          <span class="issue-cover__name">Kenji<br>Sakaguchi</span>
          <span class="mag-hero__catch">知行合一な冒険野郎</span>
        </a>
      </div>
      <div class="mag-hero__text">
        <p class="mag-hero__label"><span class="mag-hero__en">Latest Issue</span><span>最新号 発売中</span></p>
        <p class="mag-hero__story">Cover Story</p>
        <h2 class="mag-hero__title" id="mag-hero-title">Kenji Sakaguchi</h2>
        <p class="mag-hero__sub">知行合一な冒険野郎</p>
        <p class="mag-hero__links"><a class="mag-hero__btn mag-hero__btn--line" href="{href}">Read the Cover Story</a><a class="mag-hero__btn" href="{ISSUE["buy"]}"{BUY_ATTR}>Buy Now<svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
        <p class="mag-hero__note">全国の書店にて発売中<a class="mag-hero__back" href="backnumber.html">Back Number</a></p>
      </div>
    </div>
  </section>'''


def pin_row(a):
    sub = (a['sub'] or '').splitlines()[0] if a['sub'] and a['sub'].strip() else ''
    return (f'          <li><a class="pin-row" href="{target(a["path"])}">'
            f'<span class="pin-row__thumb"><img src="../../{a["img"]}" alt="" loading="lazy"></span>'
            f'<span class="pin-row__text"><span class="pin-row__meta">{esc(label_of(a))}</span>'
            f'<span class="pin-row__title">{esc(ttl(a))}</span>'
            + (f'<span class="pin-row__sub">{esc(sub)}</span>' if sub else '') +
            '</span></a></li>')


def section_pin_grid(kind, sid, title, more, main_path, main_label, main_title, main_sub, main_ic=''):
    """マダムフィガロ式：段ごと画面に固定し、右の大きな記事は止めたまま、左の一覧だけ流す（pin-scroll.js）"""
    m = a_of(main_path)
    pool = [a for a in arts if group_of(a) == kind and a['img'] and a['path'] != m['path']
            and 'kenji-sakaguchi' not in a['path']][:6]
    rows = '\n'.join(pin_row(a) for a in pool)
    ic = f' class="{main_ic}"' if main_ic else ''
    return f'''
  <section class="ed-section pin pin-grid" id="{sid}" aria-labelledby="{sid}-title" data-pin="y" data-pin-speed="0.7">
    <div class="container pin__sticky" data-pin-sticky>
      {ed_head('', title, '', more, mod='ed-head--rule', hid=sid + '-title')}
      <div class="pin-grid__body">
        <div class="pin__view pin-grid__view" data-pin-view>
          <ol class="pin-grid__list" data-pin-track>
{rows}
          </ol>
        </div>
        <a class="pin-grid__main" href="{target(main_path)}">
          <figure class="pin-grid__media"><img{ic} src="../../{m["img"]}" alt="" loading="lazy"></figure>
          <span class="pin-grid__label">{esc(main_label)}</span>
          <span class="pin-grid__title">{esc(main_title)}</span>
          <span class="pin-grid__sub">{esc(main_sub)}</span>
        </a>
      </div>
      <span class="pin__bar" aria-hidden="true"><span></span></span>
    </div>
  </section>'''


def section_isplit_b(kind, sid, title, more, main_path, main_label, main_title, main_sub, main_ic='', n=8, flip=False):
    """B案の INTERVIEW・TRAVEL・COLUMN：左は2列の一覧がふつうに流れ、右の大きな記事はヘッダーの下で止まる（ヘッダーと合わせて画面の高さちょうど）"""
    m = a_of(main_path)
    ic = f' class="{main_ic}"' if main_ic else ''
    flip_cls = ' isplit--flip' if flip else ''  # 固定する側を左にする（段ごとに左右を入れ替える）
    pool = [a for a in arts if group_of(a) == kind and a['img'] and a['path'] != m['path']
            and 'kenji-sakaguchi' not in a['path']][:n]
    cards = []
    for i, a in enumerate(pool, 1):
        sub = (a['sub'] or '').splitlines()[0] if a['sub'] and a['sub'].strip() else ''
        cards.append(
            f'          <li><a class="isplit-card" href="{target(a["path"])}">'
            f'<figure class="isplit-card__media"><img src="../../{a["img"]}" alt="" loading="lazy"></figure>'
            f'<span class="isplit-card__meta">{esc(label_of(a))}</span>'
            f'<span class="isplit-card__title">{esc(ttl(a))}</span>'
            + (f'<span class="isplit-card__sub">{esc(sub)}</span>' if sub else '') +
            '</a></li>')
    return f'''
  <section class="ed-section isplit{flip_cls}" id="{sid}" aria-labelledby="{sid}-title" data-isplit>
    <div class="isplit__feed">
      {ed_head('', title, '', more, mod='ed-head--rule', hid=sid + '-title')}
      <ol class="isplit__list">
{chr(10).join(cards)}
      </ol>
    </div>
    <div class="isplit__side">
      <a class="isplit__main" href="{target(main_path)}">
        <figure class="isplit__media"><img{ic} src="../../{m["img"]}" alt="" loading="lazy"></figure>
        <span class="isplit__text">
          <span class="isplit__label">{esc(main_label)}</span>
          <span class="isplit__title">{esc(main_title)}</span>
          <span class="isplit__sub">{esc(main_sub)}</span>
          <span class="isplit__more">Read the story<svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></span>
        </span>
      </a>
    </div>
  </section>'''


def page_top(design):
    # 左（写真と記事）が流れ、右（最新号・ランキング）は止まる。BACK NUMBER はフッターのすぐ上
    # 上：写真と最新号。各カテゴリの段は画面に固定して中だけ流す（マダムフィガロ式）。TRAVEL は横に流す
    # 冒頭は最新号の雑誌そのものを大きく見せる
    return (hero_issue_b() + notice_bar() +
            section_latest_slide_b() +
            section_isplit_b('interview', 'interview', 'Interview', 'list.html', '2025/11/18/megumi/index.html',
                             'Pick Up Interview', 'MEGUMI', '進取果敢な女侍', 'obj-48') +
            section_isplit_b('travel', 'travel', 'Travel', 'travel.html',
                             '2025/11/18/laurent-perrier-tales-of-grand-siecle/index.html',
                             'Pick Up Travel', 'Laurent-Perrier', 'Tales of Grand Siècle', flip=True) +
            section_video() +
            section_isplit_b('column', 'column', 'Column', 'column.html', '2020/06/24/life-is-a-journey-18/index.html',
                             'Life is a Journey', '#018 TERU (GLAY)', '旅は人生、人生は旅') +
            section_voice() + section_cover() + '\n')


# ------------------------------------------------------------------
# VIDEO（その場で再生できる映像の一覧）
# ------------------------------------------------------------------
VIDEO_CAT = {'INTERVIEW': 'interview', 'TRAVEL': 'travel', 'Special Travel': 'travel', 'OVERSEAS': 'travel',
             'ADVENTURE JAPAN': 'travel'}  # COLUMN は外す（コラムに貼ってあるのは他の人の音楽の YouTube で、自前の映像ではないため）


YT_CHANNEL = 'UC0tFvjxtskreGS7ZfneQlaQ'


def youtube_feed():
    """YouTube チャンネルの新着（本番の ak_youtube_feed と同じ：RSS から最大15本、ショートは除く）。
    読めたら youtube_feed.json にとっておき、読めないとき（オフライン）はそれを使う"""
    import urllib.request
    from datetime import datetime
    cache = os.path.join(SCRATCH, 'youtube_feed.json')
    try:
        with urllib.request.urlopen('https://www.youtube.com/feeds/videos.xml?channel_id=' + YT_CHANNEL, timeout=8) as r:
            body = r.read().decode('utf-8')
        out = []
        for e in re.findall(r'<entry>(.*?)</entry>', body, re.S):
            m = re.search(r'<yt:videoId>([^<]+)</yt:videoId>', e)
            if not m or '/shorts/' in e:
                continue
            t = re.search(r'<title>([^<]*)</title>', e)
            d = re.search(r'<published>([^<]+)</published>', e)
            out.append({'id': m.group(1), 'title': html.unescape(t.group(1) if t else ''),
                        'date': datetime.fromisoformat(d.group(1)).strftime('%Y-%m-%d') if d else ''})
        if out:
            json.dump(out, open(cache, 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
            return out
    except Exception:
        pass
    return json.load(open(cache, encoding='utf-8')) if os.path.exists(cache) else []


def video_items(n=60):
    """本番の ak_videos と同じ並び：YouTube の入った記事と、チャンネルの新着を合わせて新しい順。
    同じ動画は記事のほうを優先。コラムは出さない（貼ってあるのは他の人の音楽の YouTube のため）"""
    vids = json.load(open(os.path.join(SCRATCH, 'videos.json'), encoding='utf-8'))
    lst = {}
    for v in vids:
        if v['id'] in lst:
            continue
        lst[v['id']] = dict(v, key=VIDEO_CAT.get(v['cat'], 'column' if v['cat'] == 'COLUMN' else 'other'))
    for v in youtube_feed():
        if v['id'] in lst:
            lst[v['id']]['date'] = max(lst[v['id']]['date'], v['date'])
        else:
            lst[v['id']] = dict(v, key='youtube', sub='', path='')
    out = sorted(lst.values(), key=lambda v: v['date'], reverse=True)
    out = [v for v in out if v['key'] in ('interview', 'travel', 'youtube')]
    return out[:n]


VIDEO_LABELS = {'interview': 'Interview', 'travel': 'Travel', 'youtube': 'YouTube'}


def video_meta(v):
    return VIDEO_LABELS[v['key']]


def video_href(v):
    return target(v['path']) if v['path'] else ''


def video_card(v, i):
    href = video_href(v)
    mid = ' is-mid' if i % 3 == 1 else ''
    return (
        f'        <li class="video-grid__item{mid}" data-cat="{v["key"]}">\n'
        f'          <button type="button" class="video-card" data-modal-video data-yt="{v["id"]}"'
        f' data-title="{esc(v["title"])}"' + (f' data-href="{href}"' if href else '') + '>\n'  # 押すとその場でポップアップ再生（上のプレーヤーへ戻さない）
        f'            <span class="video-card__media"><img src="https://i.ytimg.com/vi/{v["id"]}/hqdefault.jpg" alt="" loading="lazy">'
        f'<span class="video-card__play"><svg width="18" height="18" aria-hidden="true"><use href="#i-play"/></svg></span>\n'
        f'            <span class="video-card__text">'
        f'<span class="video-card__meta">{esc(video_meta(v))}</span>'
        f'<span class="video-card__title">{esc(v["title"])}</span>'
        f'<span class="video-card__sub">{esc(v["sub"])}</span></span></span>\n'
        f'          </button>\n'
        f'        </li>')


def page_video(design):
    """本番の page-video.php と同じ形"""
    vids = video_items()
    first = vids[0]
    cards = '\n'.join(video_card(v, i) for i, v in enumerate(vids))
    head = mag_opener('VIDEO', '', '', f'https://i.ytimg.com/vi/{first["id"]}/maxresdefault.jpg',
                      [{'label': v['title'], 'href': video_href(v) or 'https://www.youtube.com/watch?v=' + v['id']} for v in vids[:4]], '', wide=True)
    cats = [c for c in VIDEO_LABELS if any(v['key'] == c for v in vids)]
    if len(cats) > 1:
        filt = ('      <div class="video-filter" role="group" aria-label="区分で絞り込む" data-filter-group>\n'
                '        <button type="button" data-filter="all" aria-pressed="true">All</button>\n' +
                ''.join(f'        <button type="button" data-filter="{c}" aria-pressed="false">{VIDEO_LABELS[c]}</button>\n' for c in cats) +
                '      </div>')
    else:
        filt = '      <div class="video-filter" aria-hidden="true"></div>'
    fhref = video_href(first)
    link_attr = f'href="{fhref}"' if fhref else 'href="#" hidden'
    return head + f'''
  <section class="video-page" data-video aria-label="映像">
    <div class="container">
      <div class="video-feature">
        <div class="video-stage" data-video-stage>
          <button class="video-poster" type="button" data-video-play data-yt="{first["id"]}" data-title="{esc(first["title"])}">
            <img src="https://i.ytimg.com/vi/{first["id"]}/maxresdefault.jpg" alt="">
            <span class="video-poster__icon"><svg width="26" height="26" aria-hidden="true"><use href="#i-play"/></svg></span>
            <span class="visually-hidden">再生する</span>
          </button>
        </div>
        <div class="video-feature__text">
          <p class="video-feature__meta" data-video-meta>{esc(video_meta(first))}</p>
          <h2 class="video-feature__title" data-video-title>{esc(first["title"])}</h2>
          <p class="video-feature__sub" data-video-sub>{esc(first["sub"])}</p>
          <p class="video-feature__links"><a class="text-link" {link_attr} data-video-link>記事を読む</a><a class="text-link" href="https://www.youtube.com/channel/{YT_CHANNEL}" target="_blank" rel="noopener">YouTube</a></p>
        </div>
      </div>
{filt}
      <ul class="video-grid" data-filter-list data-more-list>
{cards}
      </ul>
      <button class="load-more" type="button" data-more>MORE STORIES{ARROW}</button>
    </div>
  </section>
'''


# ------------------------------------------------------------------
# カテゴリのページ（TRAVEL・COLUMN）：扉＋タブで絞り込める一覧
# ------------------------------------------------------------------
import re as _re
JP_STAY = _re.compile(r'星のや|星野|界 |界-|界　|リゾナーレ|OMO|BEB|青森屋|奥入瀬|トマム')


def travel_key(a):
    t = a['title'] + ' ' + (a['sub'] or '')
    if a['cat'] == 'ADVENTURE JAPAN' or JP_STAY.search(t):
        return 'adventure-japan', 'Adventure Japan'
    if a['cat'] == 'DOMESTIC':
        return 'domestic', 'Domestic'
    return 'overseas', 'Overseas'


def column_key(a):
    t = a['title'] + ' ' + (a['sub'] or '')
    if 'LIFE IS A JOURNEY' in t.upper():
        return 'life', 'Life is a Journey'
    if '魁' in t:
        return 'otokotabi', '魁!!!男旅'
    if 'mirror' in t.lower():
        return 'mirror', 'Man in the Mirror'
    return 'physique', "King's Physique"


CATEGORY = {
    'travel': dict(title='TRAVEL', count='86 Journeys', img='wp-content/uploads/2025/11/pc-3.jpg',
                   cats=('TRAVEL', 'OVERSEAS', 'ADVENTURE JAPAN', 'DOMESTIC', 'Special Travel'), key=travel_key,
                   tabs=[('adventure-japan', 'Adventure Japan'), ('domestic', 'Domestic'), ('overseas', 'Overseas')]),
    'column': dict(title='COLUMN', count='45 Columns', img='wp-content/uploads/2020/06/200622_pc.jpg',
                   cats=('COLUMN',), key=column_key,
                   tabs=[('life', 'Life is a Journey'), ('otokotabi', '魁!!!男旅'), ('mirror', 'Man in the Mirror'), ('physique', "King's Physique")]),
}


_SEARCH_TEXT = {}


def search_text(a):
    """検索用に、本文の冒頭（リード・クレジット・話し手の名前・見出し・最初の1000字ほど）をまとめる。
    タイトルが英語の記事も、日本語の名前（坂口、那須川など）で見つかるように"""
    if a['path'] in _SEARCH_TEXT:
        return _SEARCH_TEXT[a['path']]
    try:
        lead, credit, blocks = parse_post(a)
    except Exception:
        lead, credit, blocks = '', '', []
    names = {v['name'] for k, v in blocks if k == 'turn' and v.get('name')}
    heads = [v for k, v in blocks if k == 'heading']
    body = ''.join(v for k, v in blocks if k == 'text')[:1000]
    t = re.sub(r'\s+', ' ', ' '.join([lead, credit, ' '.join(names), ' '.join(heads), body]))
    _SEARCH_TEXT[a['path']] = t
    return t


def page_search(design):
    """検索結果のページ：全記事を並べておき、search.js が ?s= の言葉で絞り込む（タイトル・サブタイトル・カテゴリから探す）"""
    items = [a for a in arts if a['img']]
    cards = []
    for a in items:
        words = ' '.join(x for x in (ttl(a), a.get('sub') or '', a.get('cat') or '', label_of(a), search_text(a)) if x)
        cards.append(piece(a, pcls(design), attrs=f' data-search="{esc(words.lower())}" hidden'))
    head = list_opener('SEARCH', '', '')
    return head + f'''
  <section class="list-body search-page" data-search-scope>
    <div class="container">
      <form class="search-page__form" action="search.html" method="get" role="search">
        <label class="visually-hidden" for="search-page-input">サイト内を検索</label>
        <input id="search-page-input" type="search" name="s" placeholder="キーワードを入れる（例：坂口、Madrid）" autocomplete="off" data-search-input>
        <button type="submit" aria-label="検索"><svg width="22" height="22" aria-hidden="true"><use href="#i-search"/></svg></button>
      </form>
      <p class="search-page__status" data-search-status aria-live="polite"></p>
      <div class="rhythm" data-search-list>
{chr(10).join(cards)}
      </div>
    </div>
  </section>
'''


def page_category(kind):
    c = CATEGORY[kind]
    pool = [a for a in arts if a['cat'] in c['cats'] and a['img']]
    items = list(pool)  # 全記事を入れておき、MORE STORIES で9本ずつ出す（load-more.js）
    # どのタブにも記事が入るように、足りない分類の記事を新しい順に足す
    for k, _ in c['tabs']:
        if not any(c['key'](a)[0] == k for a in items):
            items += [a for a in pool if c['key'](a)[0] == k][:3]
    cards = []
    for a in items:
        key, label = c['key'](a)
        cards.append(piece(a, 'piece rhythm__item piece--overlay', label=label, attrs=f' data-cat="{key}"'))
    tabs = '        <li><button type="button" data-filter="all" aria-pressed="true">ALL</button></li>\n' + '\n'.join(
        f'        <li><button type="button" data-filter="{k}" aria-pressed="false">{esc(n)}</button></li>' for k, n in c['tabs'])
    head = list_opener(c['title'], c['count'],
                       f'<figure class="list-head__media"><img src="../../{c["img"]}" alt=""></figure>', tabs, filter_tabs=True,
                       contents=[{'label': ttl(a), 'href': target(a['path']), 'meta': ''} for a in pool[:4]])
    return head + f'''
  <section class="list-body">
    <div class="container">
      <div class="rhythm" data-filter-list data-more-list>
{chr(10).join(cards)}
      </div>
      <button class="load-more" type="button" data-more>MORE STORIES{ARROW}</button>
    </div>
  </section>
'''

# ------------------------------------------------------------------
# プライバシーポリシー・サイトのご利用について（文字だけの固定ページ。WordPress では build_theme.py がテンプレートにする）
# ------------------------------------------------------------------
POLICY_PAGES = {
    'privacy': ('PRIVACY POLICY', 'プライバシーポリシー', [
        ('', ['ADVENTURE KING 編集部（以下「当編集部」）は、ウェブサイト「ADVENTURE KING」（以下「本サイト」）をご覧になる皆さまの個人情報を、次の方針にもとづいて大切に扱います。']),
        ('集める情報', ['本サイトでは、お問い合わせの際にお名前・メールアドレスなどをお預かりすることがあります。',
                       'また、本サイトをより良くするため、Cookie などを使って閲覧の状況（見たページ、使っているブラウザや端末の種類など）を記録することがあります。これらの情報だけで、個人を特定することはありません。']),
        ('使う目的', ['お預かりした情報は、次の目的のためだけに使います。',
                     '・お問い合わせへのお返事やご連絡のため<br>・本サイトの記事や使いやすさを良くするため<br>・雑誌 ADVENTURE KING や関連する催しのご案内のため（ご希望の方のみ）']),
        ('第三者に渡すこと', ['法令にもとづく場合を除き、ご本人の同意なく第三者にお渡しすることはありません。']),
        ('外部のサービス', ['本サイトには YouTube の動画や Instagram など、外部のサービスを埋め込んでいるページがあります。これらのサービスは、それぞれの方針にもとづいて Cookie などの情報を集めることがあります。詳しくは各サービスのプライバシーポリシーをご覧ください。',
                         'Cookie は、お使いのブラウザの設定で受け取らないようにすることもできます。']),
        ('情報の管理', ['お預かりした情報は、なくしたり漏れたりしないよう、適切に管理します。']),
        ('開示・訂正・削除', ['ご本人から、ご自身の情報の開示・訂正・削除などのお申し出があった場合は、ご本人であることを確かめたうえで、すみやかに対応します。']),
        ('この方針を変えるとき', ['この方針は、必要に応じて見直すことがあります。変えたときは、本サイトでお知らせします。']),
        ('お問い合わせ', ['個人情報の扱いについてのお問い合わせは、ADVENTURE KING 編集部までご連絡ください。']),
    ]),
    'terms': ('TERMS OF USE', 'サイトのご利用について', [
        ('', ['ウェブサイト「ADVENTURE KING」（以下「本サイト」）をご覧になる前に、次の内容をお読みください。本サイトをご覧になった時点で、この内容に同意いただいたものとします。']),
        ('著作権', ['本サイトに載せている文章・写真・映像・イラスト・ロゴなどの著作権は、ADVENTURE KING 編集部、または取材にご協力いただいた方や写真家などの権利者にあります。',
                   '私的な利用の範囲をこえて、無断で転載・複製・改変・配布することはお断りします。']),
        ('リンクについて', ['本サイトへのリンクは、原則として自由です。ただし、本サイトの内容を自分のページの一部のように見せるリンクや、公序良俗に反するサイトからのリンクはお断りします。']),
        ('掲載している情報', ['記事の内容（お店・宿・料金・営業時間など）は、取材した時点のものです。その後に変わっていることがありますので、お出かけの前に最新の情報をお確かめください。',
                           '本サイトの情報は正確であるよう努めていますが、その内容を使ったことで生じたことについて、当編集部は責任を負いかねます。']),
        ('外部のサイト', ['本サイトからリンクしている外部のサイトや、埋め込んでいる外部のサービス（YouTube など）の内容については、当編集部は責任を負いかねます。']),
        ('してはいけないこと', ['本サイトのしくみをこわす行い、他の方の迷惑になる行い、法令に反する行いはおやめください。']),
        ('内容を変えるとき', ['本サイトの内容や、このページの内容は、予告なく変えることがあります。']),
    ]),
}


def page_policy(key):
    title, ja, blocks = POLICY_PAGES[key]
    body = []
    for h, paras in blocks:
        ps = ''.join(f'<p>{x}</p>' for x in paras)
        if h:
            body.append(f'        <section class="ak-page__sec"><h2>{h}</h2><div class="ak-page__text">{ps}</div></section>')
        else:
            body.append(f'        <div class="ak-page__intro">{ps}</div>')
    body.append('        <p class="ak-page__date">2026年12月 制定</p>')
    return list_opener(title, '', '') + f'''
  <section class="list-body">
    <div class="container ak-page">
        <p class="ak-page__lead">{ja}</p>
{chr(10).join(body)}
    </div>
  </section>
'''


PAGES = {
    'interview.html': ('Kenji Sakaguchi（対談記事）', ['article.css', 'chat.css'], page_interview),
    'article.html': ('星のや京都（記事）', ['article.css'], page_article),
    'list.html': ('INTERVIEW（一覧）', ['list.css'], page_list),
    'video.html': ('VIDEO（映像）', ['list.css', 'video.css'], page_video),
    'travel.html': ('TRAVEL（カテゴリ）', ['list.css'], lambda design: page_category('travel')),
    'column.html': ('COLUMN（カテゴリ）', ['list.css'], lambda design: page_category('column')),
    'search.html': ('SEARCH', ['list.css'], page_search),
    'about.html': ('ABOUT US', ['page.css'], page_about),
    'backnumber.html': ('COVER（バックナンバー）', ['list.css', 'page.css'], page_backnumber),
    'privacy.html': ('プライバシーポリシー', ['list.css', 'page.css'], lambda design: page_policy('privacy')),
    'terms.html': ('サイトのご利用について', ['list.css', 'page.css'], lambda design: page_policy('terms')),
}

for _g in VOICES:
    PAGES[f'voice-{_g["key"]}.html'] = (f'{_g["ja"]}（VOICE）', ['list.css', 'voice.css'], page_voice_guest(_g))

RANKING = parse_ranking()


# ------------------------------------------------------------------
# 写真の軽量化（モック用）：元の写真（wp-content）はそのまま、枠の大きさに合わせて縮めた WebP を
# _mock/shared/img/w{幅}/ に作り、ページからはそちらを読む。一度作ったものは作り直さない
# ------------------------------------------------------------------
import subprocess
from concurrent.futures import ThreadPoolExecutor

IMG_JOBS = {}
THUMB_CLS = ('row__media', 'pin-row__thumb', 'rank-row__thumb', 'top-rank__thumb', 'latest-band__thumb',
             'index-list__thumb', 'contents__thumb', 'chat__icon', 'gallery__thumbs', 'cover-item',
             'profile__photo', 'about-covers', 'bn-grid', 'marquee', 'lslide-article__thumb')
KEEP_CLS = ('lslide__bg-item', 'issue-hero', 'mag-hero')
CARD_CLS = ('piece__media', 'card__media', 'latest-cat__media', 'video-thumb__media', 'video-card__media',
            'stack__card', 'issue-cover', 'isplit-card__media', 'list-head__media', 'post-photo--column')


def img_size(path):
    """JPEG・PNG の (横幅, 高さ) をファイルの頭から読む（読めないときは (None, None)）"""
    try:
        b = open(path, 'rb').read()
    except OSError:
        return None, None
    if b[:8] == b'\x89PNG\r\n\x1a\n':
        return int.from_bytes(b[16:20], 'big'), int.from_bytes(b[20:24], 'big')
    if b[:2] == b'\xff\xd8':
        i = 2
        while i < len(b) - 9:
            if b[i] != 0xFF:
                i += 1
                continue
            m = b[i + 1]
            if 0xC0 <= m <= 0xCF and m not in (0xC4, 0xC8, 0xCC):
                return int.from_bytes(b[i + 7:i + 9], 'big'), int.from_bytes(b[i + 5:i + 7], 'big')
            if m in (0xD8, 0x01) or 0xD0 <= m <= 0xD7:
                i += 2
                continue
            i += 2 + int.from_bytes(b[i + 2:i + 4], 'big')
    return None, None


def img_width(path):
    """JPEG・PNG の横幅を、ファイルの頭から読む（読めないときは None）"""
    try:
        b = open(path, 'rb').read()
    except OSError:
        return None
    if b[:8] == b'\x89PNG\r\n\x1a\n':
        return int.from_bytes(b[16:20], 'big')
    if b[:2] == b'\xff\xd8':
        i = 2
        while i < len(b) - 9:
            if b[i] != 0xFF:
                i += 1
                continue
            m = b[i + 1]
            if 0xC0 <= m <= 0xCF and m not in (0xC4, 0xC8, 0xCC):
                return int.from_bytes(b[i + 7:i + 9], 'big')
            if m in (0xD8, 0x01) or 0xD0 <= m <= 0xD7:
                i += 2
                continue
            i += 2 + int.from_bytes(b[i + 2:i + 4], 'big')
    return None


def opt_src(rel, w):
    """'wp-content/uploads/…' → '../shared/img/w{w}/….avif'（変換は最後にまとめて行う）"""
    src = os.path.join(ROOT, urllib.parse.unquote(rel))
    if not os.path.exists(src) or rel.lower().endswith(('.gif', '.svg')):
        return None
    out_rel = f'shared/img/w{w}/' + rel[len('wp-content/uploads/'):] + '.avif'
    IMG_JOBS[out_rel] = (src, w)
    return '../' + out_rel


def optimize_html(html):
    """ページ内の写真を、置かれている枠に合った大きさの WebP に差し替える"""
    def rep(m):
        rel = m.group(2)
        before = html[max(0, m.start() - 240):m.start()]
        cls = ' '.join(re.findall(r'class="([^"]*)"', before)[-2:])
        # 大きく見せる背景で、元の写真がもともと小さいもの（LATEST の背景）は、再圧縮せず元のまま使う
        if any(c in cls for c in KEEP_CLS):
            return m.group(1) + '../../' + rel + '"'
        w = 320 if any(c in cls for c in THUMB_CLS) else 800 if any(c in cls for c in CARD_CLS) else 1600
        new = opt_src(rel, w)
        return m.group(1) + (new or '../../' + rel) + '"'
    return re.sub(r'(<img[^>]*?\ssrc=")\.\./\.\./(wp-content/uploads/[^"]+)"', rep, html)


def run_img_jobs():
    # AVIF（品質75）：WebP 品質90 と同じくらいの画質で、2割ほど軽い。
    # avifenc は縮小できないので、cwebp で縮小した無劣化の画像を経由する。作れないときは WebP 品質90 にする
    import shutil, tempfile

    def one(item):
        out_rel, (src, w) = item
        out = os.path.join(MOCK, out_rel)
        if os.path.exists(out):
            return 0
        os.makedirs(os.path.dirname(out), exist_ok=True)
        width = img_width(src)
        resize = ['-resize', str(w), '0'] if width and width > w else []
        with tempfile.TemporaryDirectory() as td:
            mid, png = os.path.join(td, 'm.webp'), os.path.join(td, 'm.png')
            ok = (subprocess.run(['cwebp', '-quiet', '-lossless', '-z', '0', '-metadata', 'none'] + resize + [src, '-o', mid], capture_output=True).returncode == 0
                  and subprocess.run(['dwebp', '-quiet', mid, '-o', png], capture_output=True).returncode == 0
                  and subprocess.run(['avifenc', '-q', '75', '-s', '6', '-j', '1', png, out], capture_output=True).returncode == 0
                  and os.path.exists(out))
            if not ok:
                r = subprocess.run(['cwebp', '-quiet', '-mt', '-q', '90', '-metadata', 'none'] + resize + [src, '-o', out], capture_output=True)
                if r.returncode != 0 or not os.path.exists(out):
                    # 変換できない写真は元のファイルをそのまま置く（ブラウザは中身で形式を判断する）
                    shutil.copyfile(src, out)
        return 1
    with ThreadPoolExecutor(max_workers=os.cpu_count() or 8) as ex:
        n = sum(ex.map(one, IMG_JOBS.items()))
    print('images', len(IMG_JOBS), 'converted now', n)


DESIGN = 'b'


def to_root(html, depth):
    """ページは b/ に置く前提の道筋で組み立て、書き出すときに _mock/ 直下から見た形に直す（../ を1つ減らす）
    depth：0＝_mock/ 直下のページ、1＝_mock/posts/ の記事"""
    up, new = '../' * (depth + 1), '../' * depth
    for q in ('="', "url('", 'url("', 'url(', ', '):
        html = html.replace(q + up, q + new)
    return with_version(html)


_VER = {}
def with_version(html):
    """CSS・JS に中身の指紋（?v=）を付ける。直したものを見る人のブラウザが、古いものを使い続けないように"""
    import hashlib
    def add(m):
        rel = m.group(3)
        f = os.path.join(MOCK, rel)
        if rel not in _VER or rel.startswith('shared/en/'):
            try:
                _VER[rel] = hashlib.md5(open(f, 'rb').read()).hexdigest()[:8]
            except OSError:
                return m.group(0)
        return f'{m.group(1)}{m.group(2)}{rel}?v={_VER[rel]}"'
    return re.sub(r'((?:src|href)=")((?:\.\./)*)((?:shared/(?:js|css|en)|css)/[\w.-]+\.(?:js|css))"', add, html)


def build(design):
    global DESIGN
    DESIGN = design
    d = MOCK  # URL に案の名前（b/）を出さない：_mock/ 直下に書き出す
    # ヘッダー・フッターの元（手書き）。道筋は b/ に置いたときの形のまま
    src = open(os.path.join(MOCK, '_build', 'layout.html'), encoding='utf-8').read()
    head = src[:src.index('<body')]
    pre = src[src.index('<body'):src.index('<main>')]
    main = src[src.index('<main>'):src.index('</main>') + len('</main>')]
    post = src[src.index('</main>') + len('</main>'):]

    label = 'B案（白・編集グリッド型）'
    head = head.replace(MOCKBAR_CSS, '')
    pre = rewrite_nav(pre)
    post = drop_mockbar(rewrite_nav(post))

    # トップページも生成する（トップだけ top.css を読む）
    head = head.replace('<link rel="stylesheet" href="css/top.css">\n', '')
    pre = pre.replace('<body class="page-top">', '<body>')
    th = head.replace(CSS_ANCHOR, CSS_ANCHOR + '<link rel="stylesheet" href="css/top.css">\n')
    tp = pre.replace('<body>', '<body class="page-top">', 1)
    index = th + tp + '<main>\n' + page_top(design) + '</main>' + post
    open(os.path.join(d, 'index.html'), 'w', encoding='utf-8').write(to_root(optimize_html(index), 0))

    for page, (title, css, fn) in PAGES.items():
        h = re.sub(r'<title>.*?</title>', f'<title>{title} | ADVENTURE KING</title>', head)
        links = ''.join(f'<link rel="stylesheet" href="css/{c}">\n' for c in css)
        h = h.replace(CSS_ANCHOR, CSS_ANCHOR + links)
        body_cls = 'page-' + page.split('.')[0]
        p = pre.replace('<body>', f'<body class="{body_cls}">', 1)
        out = h + p + '<main>\n' + fn(design) + '\n</main>' + post
        open(os.path.join(d, page), 'w', encoding='utf-8').write(to_root(optimize_html(out), 0))
        print('wrote', design, page)

    build_posts(design, head, pre, post, label)


if __name__ == '__main__':  # wxr.py から関数だけ読み込めるように
    build('b')
    run_img_jobs()
