"""WordPress に取り込むファイル（WXR）を作る
・articles.json の全記事を、タイトル・日付・カテゴリ・抜粋（副題）・本文・アイキャッチつきで書き出す
・本文は今のサイトの記事ページから読み取り、ブロックエディタの段落・見出し・画像・対談（グループ）にする
・アイキャッチは「添付ファイル」として入れる（取り込み時に今のサイトから写真をダウンロードする）。
  本文の写真は数が多いので、今のサイトの写真をそのまま表示する（テスト用）

  cd adventureking.jp
  python3 -I _mock/_build/wxr.py "$PWD" > _mock/_build/adventureking-wxr.xml
"""
import html
import json
import sys
import os
import re
import urllib.parse

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import build as B  # noqa: E402  （build.py の読み取り関数を使う。build は実行されない）

LIVE = 'https://adventureking.jp/'
# トップの各段の右に大きく出す記事（Pick Up）とそのラベル
PICKUP = {
    '2025/11/18/megumi/index.html': 'Pick Up Interview',
    '2025/11/18/laurent-perrier-tales-of-grand-siecle/index.html': 'Pick Up Travel',
    '2020/06/24/life-is-a-journey-18/index.html': 'Life is a Journey',
}
# 映像のある記事（YouTube の ID）
_HERE = os.path.dirname(os.path.abspath(__file__))
YT = {}
for _f in ('videos.json', 'home_videos.json'):
    import json as _json
    for _v in _json.load(open(os.path.join(_HERE, _f), encoding='utf-8')):
        YT.setdefault(_v['path'], _v['id'])
TRAVEL_CHILD = {'ADVENTURE JAPAN', 'OVERSEAS', 'DOMESTIC', 'Special Travel'}


def slugify(name):
    s = re.sub(r'[^a-z0-9]+', '-', name.lower()).strip('-')
    return s or 'cat-' + str(abs(hash(name)) % 10000)


BAD = re.compile('[\x00-\x08\x0b\x0c\x0e-\x1f]')  # XML に入れられない制御文字


def cdata(s):
    return '<![CDATA[' + BAD.sub('', s or '').replace(']]>', ']]]]><![CDATA[>') + ']]>'


def esc(t):
    return t.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;')


def live(path):
    return LIVE + path.lstrip('/')


def blocks_to_html(blocks):
    out = []
    for kind, v in blocks:
        if kind == 'photo':
            out.append(f'<!-- wp:image -->\n<figure class="wp-block-image"><img src="{html.escape(live(v))}" alt=""/></figure>\n<!-- /wp:image -->')
        elif kind == 'heading':
            out.append(f'<!-- wp:heading -->\n<h2 class="wp-block-heading">{html.escape(v)}</h2>\n<!-- /wp:heading -->')
        elif kind == 'text':
            for t in (v if isinstance(v, list) else [v]):
                out.append(f'<!-- wp:paragraph -->\n<p>{html.escape(t)}</p>\n<!-- /wp:paragraph -->')
        elif kind == 'turn':
            side = v.get('side', 'guest')
            inner = [f'<!-- wp:paragraph {{"className":"chat-name"}} -->\n<p class="chat-name"><strong>{html.escape(v.get("name") or "")}</strong></p>\n<!-- /wp:paragraph -->']
            for t in v.get('text', []):
                inner.append(f'<!-- wp:paragraph -->\n<p>{html.escape(t)}</p>\n<!-- /wp:paragraph -->')
            out.append(f'<!-- wp:group {{"className":"chat-turn is-{side}"}} -->\n<div class="wp-block-group chat-turn is-{side}">'
                       + '\n'.join(inner) + '</div>\n<!-- /wp:group -->')
    return '\n\n'.join(out)


def body_of(a):
    try:
        lead, credit, blocks = parse(a)
    except Exception:
        return ''
    parts = []
    if lead:
        parts.append(f'<!-- wp:paragraph {{"className":"lead"}} -->\n<p class="lead">{html.escape(lead)}</p>\n<!-- /wp:paragraph -->')
    parts.append(blocks_to_html(blocks))
    if credit:
        parts.append(f'<!-- wp:paragraph {{"className":"credit"}} -->\n<p class="credit">{html.escape(credit)}</p>\n<!-- /wp:paragraph -->')
    return '\n\n'.join(p for p in parts if p)


def parse(a):
    r = B.parse_post(a)
    # parse_post は (lead, credit, blocks) か dict を返す。どちらにも合わせる
    if isinstance(r, dict):
        lead, credit, blocks = r.get('lead', ''), r.get('credit', ''), r.get('blocks', [])
    else:
        lead, credit, blocks = r[0], r[1], r[2]
    if hasattr(B, 'to_dialogue'):
        blocks = B.to_dialogue(blocks)
    return lead, credit, blocks


CHAT_ICONS = {}


def main():
    arts = B.arts if hasattr(B, 'arts') else []
    cats = sorted({a['cat'] for a in arts if a['cat']})
    if any(c in TRAVEL_CHILD for c in cats) and 'TRAVEL' not in cats:
        cats.append('TRAVEL')
    out = ['<?xml version="1.0" encoding="UTF-8" ?>',
           '<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" '
           'xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:wfw="http://wellformedweb.org/CommentAPI/" '
           'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">',
           '<channel>', '<title>ADVENTURE KING（テスト）</title>', '<link>https://example.com</link>',
           '<language>ja</language>', '<wp:wxr_version>1.2</wp:wxr_version>',
           '<wp:base_site_url>https://example.com</wp:base_site_url>', '<wp:base_blog_url>https://example.com</wp:base_blog_url>',
           '<wp:author><wp:author_id>1</wp:author_id><wp:author_login>' + cdata('editor') + '</wp:author_login>'
           '<wp:author_display_name>' + cdata('ADVENTURE KING 編集部') + '</wp:author_display_name></wp:author>']
    for i, c in enumerate(cats, 1):
        parent = slugify('TRAVEL') if c in TRAVEL_CHILD else ''
        out.append(f'<wp:category><wp:term_id>{i}</wp:term_id><wp:category_nicename>{cdata(slugify(c))}</wp:category_nicename>'
                   f'<wp:category_parent>{cdata(parent)}</wp:category_parent><wp:cat_name>{cdata(c)}</wp:cat_name></wp:category>')
    pid = 1000
    for a in arts:
        pid += 2
        post_id, att_id = pid, pid + 1
        slug = urllib.parse.unquote(a['path'].split('/')[3])
        date = a['date'] + ' 10:00:00'
        meta = ''
        extra = {}
        if a['path'] in PICKUP:
            extra.update({'_ak_pickup': '1', '_ak_pickup_label': PICKUP[a['path']]})
        if a['path'] in YT:
            extra['_ak_youtube'] = YT[a['path']]
        meta += ''.join(f'<wp:postmeta><wp:meta_key>{k}</wp:meta_key><wp:meta_value>{cdata(v)}</wp:meta_value></wp:postmeta>'
                        for k, v in extra.items())
        if a.get('img'):
            meta += f'<wp:postmeta><wp:meta_key>_thumbnail_id</wp:meta_key><wp:meta_value>{att_id}</wp:meta_value></wp:postmeta>'
        cat = ''
        if a['cat']:
            cat = f'<category domain="category" nicename="{html.escape(slugify(a["cat"]))}">{cdata(a["cat"])}</category>'
        sub = (a.get('sub') or '').strip()
        # 対談の話し手ごとの写真（テーマが表示するときに使う。WordPress の本文には入れない）
        try:
            turns = [v for k, v in parse(a)[2] if k == 'turn']
        except Exception:
            turns = []
        if turns:
            seen = {}
            for t in turns:
                ic = t.get('icon') or (B.HOST_ICON if t.get('side') == 'host' else None)
                if ic:
                    seen.setdefault(t.get('name') or '', {}).setdefault(ic, 0)
                    seen[t.get('name') or ''][ic] += 1
            if seen:
                CHAT_ICONS[slug] = {n: live(max(c, key=c.get)) for n, c in seen.items()}
        out.append('<item>'
                   f'<title>{cdata(B.ttl(a))}</title><dc:creator>{cdata("editor")}</dc:creator>'
                   f'<content:encoded>{cdata(body_of(a))}</content:encoded>'
                   f'<excerpt:encoded>{cdata(sub)}</excerpt:encoded>'
                   f'<wp:post_id>{post_id}</wp:post_id><wp:post_date>{cdata(date)}</wp:post_date>'
                   f'<wp:post_date_gmt>{cdata(date)}</wp:post_date_gmt><wp:post_name>{cdata(slug)}</wp:post_name>'
                   '<wp:status><![CDATA[publish]]></wp:status><wp:post_parent>0</wp:post_parent>'
                   '<wp:post_type><![CDATA[post]]></wp:post_type><wp:comment_status><![CDATA[closed]]></wp:comment_status>'
                   f'{cat}{meta}</item>')
        if a.get('img'):
            url = live(a['img'])
            name = os.path.splitext(os.path.basename(a['img']))[0]
            out.append('<item>'
                       f'<title>{cdata(name)}</title><dc:creator>{cdata("editor")}</dc:creator>'
                       f'<wp:post_id>{att_id}</wp:post_id><wp:post_date>{cdata(date)}</wp:post_date>'
                       f'<wp:post_name>{cdata(slugify(name))}</wp:post_name><wp:status><![CDATA[inherit]]></wp:status>'
                       f'<wp:post_parent>{post_id}</wp:post_parent><wp:post_type><![CDATA[attachment]]></wp:post_type>'
                       f'<guid isPermaLink="false">{esc(url)}</guid><wp:attachment_url>{cdata(url)}</wp:attachment_url></item>')
    # ---------- 号（表紙・購入リンク） ----------
    def issue_item(iid, title, date, slug, meta, img_url):
        att = iid + 1
        m = ''.join(f'<wp:postmeta><wp:meta_key>{k}</wp:meta_key><wp:meta_value>{cdata(v)}</wp:meta_value></wp:postmeta>'
                    for k, v in meta.items() if v)
        m += f'<wp:postmeta><wp:meta_key>_thumbnail_id</wp:meta_key><wp:meta_value>{att}</wp:meta_value></wp:postmeta>'
        out.append('<item>'
                   f'<title>{cdata(title)}</title><dc:creator>{cdata("editor")}</dc:creator>'
                   f'<content:encoded>{cdata("")}</content:encoded>'
                   f'<wp:post_id>{iid}</wp:post_id><wp:post_date>{cdata(date)}</wp:post_date>'
                   f'<wp:post_date_gmt>{cdata(date)}</wp:post_date_gmt><wp:post_name>{cdata(slug)}</wp:post_name>'
                   '<wp:status><![CDATA[publish]]></wp:status><wp:post_parent>0</wp:post_parent>'
                   f'<wp:post_type><![CDATA[ak_issue]]></wp:post_type>{m}</item>')
        out.append('<item>'
                   f'<title>{cdata(title + " 表紙")}</title><dc:creator>{cdata("editor")}</dc:creator>'
                   f'<wp:post_id>{att}</wp:post_id><wp:post_date>{cdata(date)}</wp:post_date>'
                   f'<wp:post_name>{cdata(slug + "-cover")}</wp:post_name><wp:status><![CDATA[inherit]]></wp:status>'
                   f'<wp:post_parent>{iid}</wp:post_parent><wp:post_type><![CDATA[attachment]]></wp:post_type>'
                   f'<guid isPermaLink="false">{esc(img_url)}</guid><wp:attachment_url>{cdata(img_url)}</wp:attachment_url></item>')

    BASE_IMG = 'https://baseec-img-mng.akamaized.net/images/item/origin/'
    store = [  # (商品番号, 題名, 号数, 季節, 日付, 表紙の写真)
        ('152731247', 'ISSUE 107 Summer 2026', 'ISSUE 107', 'Summer 2026', '2026-08-16', BASE_IMG + 'bb62c2e4e4fc02b0f8be01c36e1e6c70.png'),
        ('151260891', 'ISSUE 106 Summer', 'ISSUE 106', 'Summer', '2025-07-01', BASE_IMG + '03475949c88cff2f10f899713eae8466.png'),
        ('151260771', '2025 Spring', '', '2025 Spring', '2025-04-01', BASE_IMG + '0edf35ad2e8fc40b6fce7269ff290154.png'),
        ('151260597', 'ISSUE 104 Autumn / Winter 2024', 'ISSUE 104', 'Autumn / Winter 2024', '2024-11-01', BASE_IMG + '4b97a8d346812a1b12d32f9ea2095656.png'),
        ('151260296', 'ISSUE 103 Summer 2024', 'ISSUE 103', 'Summer 2024', '2024-07-01', BASE_IMG + '7d9f5977b73c16356fe2447136259ae6.png'),
        ('151260207', 'ISSUE 102 Spring 2024', 'ISSUE 102', 'Spring 2024', '2024-04-01', BASE_IMG + 'b3132f4a75f8cf616a20c2e36e323428.png'),
        ('151260131', 'ISSUE 101 Winter 2023', 'ISSUE 101', 'Winter 2023', '2023-12-01', BASE_IMG + '860ff9e005ee757dc36682c6fb9df152.png'),
    ]
    iid = 90000
    for no, title, issue_no, season, date, img in store:
        iid += 2
        meta = {'_ak_issue_no': issue_no, '_ak_season': season, '_ak_buy': f'https://akbooks.base.shop/items/{no}'}
        if no == '152731247':
            meta.update({'_ak_name': 'Kenji Sakaguchi', '_ak_catch': '知行合一な冒険野郎', '_ak_story_slug': 'kenji-sakaguchi'})  # トップで紹介するのは坂口さん。表紙の画像は本物（Yuko Sumida Jackson）
        issue_item(iid, title, date + ' 09:00:00', 'issue-' + no, meta, img)
    # それより前の号（2013〜2019年。購入リンクなし）
    for year, files in B.covers():
        for k, f in enumerate(files):
            iid += 2
            big = re.sub(r'-\d+x\d+(\.\w+)$', r'\1', f)
            src = big if os.path.exists(os.path.join(B.ROOT, urllib.parse.unquote(big))) else f
            day = max(1, 28 - k * 2)
            issue_item(iid, f'Back Number {year} — {len(files) - k:02d}', f'{year}-12-{day:02d} 09:00:00',
                       f'back-number-{year}-{len(files) - k:02d}', {'_ak_season': year}, live(src))
    out += ['</channel>', '</rss>']
    print('\n'.join(out))
    json.dump(CHAT_ICONS, open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'chat_icons.json'), 'w', encoding='utf-8'),
              ensure_ascii=False, indent=0)


if __name__ == '__main__':
    main()
