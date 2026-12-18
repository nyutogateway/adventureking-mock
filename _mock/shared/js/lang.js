/* ==========================================================
   lang.js — 日本語と英語の切り替え（JP / EN）
   ・訳は lang-en.js の辞書（window.AK_EN）。日本語の文言と完全に一致したものだけを英語に置き換える
   ・辞書にない文言（訳していない記事の本文など）は日本語のまま残す
   ・選んだ言語はブラウザに保存し、どのページでも引き継ぐ。URL に ?lang=en を付けると英語で開く
   ・英語のときは、表示前に本文を隠しておき、置き換え終わってから見せる（日本語が一瞬見えないように）
   ・<head> で lang-en.js のあとに読み込む
   ========================================================== */
(function () {
  'use strict';

  var KEY = 'ak-mock-lang';
  var root = document.documentElement;
  var DICT = window.AK_EN || {};
  // 記事ごとの英語の本文（shared/en/〇〇.js）があれば、辞書に足す
  if (window.AK_EN_PAGE) {
    for (var k in window.AK_EN_PAGE) {
      if (Object.prototype.hasOwnProperty.call(window.AK_EN_PAGE, k)) DICT[k] = window.AK_EN_PAGE[k];
    }
  }
  var ATTRS = ['aria-label', 'placeholder', 'alt', 'title'];
  var JP = /[぀-ヿ㐀-鿿]/;
  var original = new WeakMap(); // 置き換えた文字ノード → 元の日本語
  var originalAttr = new WeakMap(); // 要素 → { 属性名: 元の日本語 }
  var observer = null;
  var busy = false;

  function load() {
    try { return window.localStorage.getItem(KEY); } catch (e) { return null; }
  }
  function save(v) {
    try { window.localStorage.setItem(KEY, v); } catch (e) { /* 保存できない環境では今のページだけ */ }
  }

  // URL の ?lang=en / ?lang=ja が最優先（英語版のリンクをそのまま渡せるように）。次にブラウザに保存した言語
  var param = new URLSearchParams(location.search).get('lang');
  if (param === 'en' || param === 'ja') save(param);
  var lang = (param || load()) === 'en' ? 'en' : 'ja';
  window.akLang = function () { return lang; };

  // 英語のときは、置き換えが終わるまで本文を隠す（最長1.5秒）
  var style = document.createElement('style');
  style.textContent =
    'html.lang-pending body{visibility:hidden}' +
    'html[lang="en"] .lslide__ja,html[lang="en"] .mag-open__ja,html[lang="en"] .list-head__ja,' +
    'html[lang="en"] .vg-section__ja,html[lang="en"] .ed-head__ja,html[lang="en"] .sec-head__ja,' +
    'html[lang="en"] .buy-banner__label>span:not(.buy-banner__en),html[lang="en"] .bn-buy__title>span:not(.bn-buy__en){display:none}';
  document.head.appendChild(style);
  root.lang = lang;
  if (lang === 'en') {
    root.classList.add('lang-pending');
    setTimeout(function () { root.classList.remove('lang-pending'); }, 1500);
  }

  // ---------- 訳す ----------
  // 決まった形の文言（「〇〇 を再生」「2019年の表紙」など）
  var PATTERNS = [
    [/^(.+?)\s*\|\s*B案（白・編集グリッド型）\s*\|?\s*ADVENTURE KING デザインモック$/, function (m) { return tr(m[1]) + ' | ADVENTURE KING Design Mock'; }],
    [/^(.+) \| ADVENTURE KING$/, function (m) { return done(m[1]) ? tr(m[1]) + ' | ADVENTURE KING' : null; }],
    [/^(.+)（(.+)）$/, function (m) { return done(m[1]) && done(m[2]) ? tr(m[1]) + ' (' + tr(m[2]) + ')' : null; }],
    [/^(.+) を再生$/, function (m) { return 'Play: ' + tr(m[1]); }],
    [/^(.+) をすべて見る$/, function (m) { return 'View all ' + tr(m[1]); }],
    [/^(.+) 一覧へ$/, function (m) { return 'Back to ' + tr(m[1]); }],
    [/^(.+) 一覧$/, function (m) { return 'All ' + tr(m[1]); }],
    [/^(\d{4})年の表紙$/, function (m) { return 'Covers of ' + m[1]; }],
    [/^写真 (\d+)$/, function (m) { return 'Photo ' + m[1]; }],
    [/^#(.+)$/, function (m) { return done(m[1]) ? '#' + tr(m[1]) : null; }],
    [/^(\d+)件$/, function (m) { return m[1] + (m[1] === '1' ? ' story' : ' stories'); }]
  ];

  // 訳がなければ元の文言をそのまま返す
  function tr(s) {
    if (Object.prototype.hasOwnProperty.call(DICT, s)) return DICT[s];
    // 濁点が別の文字になっている文言（Mac で書かれた題など）も、ふつうの形に直して探す
    var n = s.normalize ? s.normalize('NFC') : s;
    if (n !== s && Object.prototype.hasOwnProperty.call(DICT, n)) return DICT[n];
    for (var i = 0; i < PATTERNS.length; i++) {
      var m = s.match(PATTERNS[i][0]);
      var out = m && PATTERNS[i][1](m);
      if (out != null) return out;
    }
    return s;
  }

  // 英語にできた（日本語が残っていない）か
  function done(s) {
    return !JP.test(tr(s));
  }

  function translateText(node) {
    var raw = node.nodeValue;
    if (!JP.test(raw)) return;
    var key = raw.trim();
    var en = tr(key);
    if (en === key) return;
    original.set(node, raw);
    node.nodeValue = raw.replace(key, en);
  }

  function translateAttrs(el) {
    for (var i = 0; i < ATTRS.length; i++) {
      var v = el.getAttribute(ATTRS[i]);
      if (!v || !JP.test(v)) continue;
      var en = tr(v.trim());
      if (en === v.trim()) continue;
      var saved = originalAttr.get(el) || {};
      saved[ATTRS[i]] = v;
      originalAttr.set(el, saved);
      el.setAttribute(ATTRS[i], en);
    }
  }

  function walk(rootNode) {
    if (rootNode.nodeType === 3) { translateText(rootNode); return; }
    if (rootNode.nodeType !== 1) return;
    if (rootNode.closest && rootNode.closest('script, style, [data-no-translate]')) return;
    translateAttrs(rootNode);
    var tw = document.createTreeWalker(rootNode, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        if (n.nodeType === 1 && /^(SCRIPT|STYLE)$/.test(n.nodeName)) return NodeFilter.FILTER_REJECT;
        if (n.nodeType === 1 && n.hasAttribute('data-no-translate')) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var n;
    while ((n = tw.nextNode())) {
      if (n.nodeType === 3) translateText(n);
      else translateAttrs(n);
    }
  }

  function restoreAll() {
    var tw = document.createTreeWalker(document.documentElement, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT);
    var n;
    while ((n = tw.nextNode())) {
      if (n.nodeType === 3) {
        if (original.has(n)) { n.nodeValue = original.get(n); original.delete(n); }
      } else if (originalAttr.has(n)) {
        var saved = originalAttr.get(n);
        for (var k in saved) n.setAttribute(k, saved[k]);
        originalAttr.delete(n);
      }
    }
  }

  // ---------- 英語版がある記事：本文を丸ごと入れ替える ----------
  // <template data-en-start> と <template data-en-body>（中身が英語の本文）のあいだが日本語の本文
  var swaps = [];
  function swapBodies() {
    document.querySelectorAll('template[data-en-body]').forEach(function (end) {
      var s = swaps.filter(function (x) { return x.end === end; })[0];
      if (!s) {
        var start = end.parentNode.querySelector('template[data-en-start]');
        if (!start) return;
        s = { start: start, end: end, ja: null, en: null };
        swaps.push(s);
      }
      if (lang === 'en' && !s.ja) {
        s.ja = document.createDocumentFragment();
        while (s.start.nextSibling && s.start.nextSibling !== end) s.ja.appendChild(s.start.nextSibling);
        var en = end.content.cloneNode(true);
        s.en = Array.prototype.slice.call(en.childNodes);
        end.parentNode.insertBefore(en, end);
      } else if (lang !== 'en' && s.ja) {
        s.en.forEach(function (n) { if (n.parentNode) n.parentNode.removeChild(n); });
        end.parentNode.insertBefore(s.ja, end);
        s.ja = null;
        s.en = null;
      }
    });
  }

  // ---------- 訳していない記事への一言 ----------
  // 記事の本文に日本語が残っているときだけ、本文の頭に「日本語のみ」と添える
  function notice() {
    var body = document.querySelector('.post-body');
    var old = document.querySelector('.lang-notice');
    if (lang !== 'en') { if (old) old.remove(); return; }
    if (!body || old || document.querySelector('template[data-en-body]')) return;
    if (!JP.test(body.textContent)) return;
    var p = document.createElement('p');
    p.className = 'lang-notice';
    p.setAttribute('data-no-translate', '');
    p.textContent = 'This story is currently available in Japanese only.';
    body.insertBefore(p, body.firstChild);
  }

  // ---------- 後から足される文言（ポップアップ・検索結果など）も訳す ----------
  function observe() {
    if (observer || !window.MutationObserver) return;
    observer = new MutationObserver(function (list) {
      if (busy || lang !== 'en') return;
      busy = true;
      list.forEach(function (m) {
        if (m.type === 'childList') m.addedNodes.forEach(walk);
        else if (m.type === 'characterData') translateText(m.target);
        else if (m.type === 'attributes') translateAttrs(m.target);
      });
      busy = false;
    });
    observer.observe(document.documentElement, {
      childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS
    });
  }

  function sync() {
    var buttons = document.querySelectorAll('[data-lang-toggle]');
    for (var i = 0; i < buttons.length; i++) {
      buttons[i].setAttribute('aria-label', lang === 'en' ? '日本語に切り替える' : 'Switch to English');
      buttons[i].setAttribute('data-lang', lang);
    }
  }

  function apply() {
    busy = true;
    root.lang = lang;
    swapBodies();
    if (lang === 'en') {
      walk(document.head.querySelector('title') || document.head);
      walk(document.body);
    } else {
      restoreAll();
    }
    notice();
    sync();
    busy = false;
    root.classList.remove('lang-pending');
  }

  function init() {
    if (lang === 'en') apply(); else sync();
    observe();
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-lang-toggle]');
      if (!b) return;
      lang = lang === 'en' ? 'ja' : 'en';
      save(lang);
      apply();
      document.dispatchEvent(new CustomEvent('ak:langchange', { detail: { lang: lang } }));
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
