/* ==========================================================
   current-bar.js — 現行サイト（静的クローン）の右下に、モックへの切り替えバーを出す
   テーマの main.js から読み込む。本番には入れない
   ========================================================== */
(function () {
  'use strict';

  var self = document.currentScript;
  if (!self) return;
  var base = new URL('../../', self.src); // = _mock/

  // 記事冒頭のカテゴリ表示が INTERVIEW なら対談記事のモックへ
  function isInterview() {
    var cat = document.querySelector('.cat-ttl');
    return !!cat && cat.textContent.trim().toUpperCase() === 'INTERVIEW';
  }

  if (document.body) run();
  else document.addEventListener('DOMContentLoaded', run);

  function run() {
  // 今のページの種類に合わせて、同じ種類のモックへ飛ばす
  var cls = document.body.className;
  var page = 'index.html';
  if (/\bsingle\b/.test(cls)) {
    if (/cover-gallery/.test(cls)) page = 'backnumber.html';
    else if (isInterview()) page = 'interview.html';
    else page = 'article.html';
  } else if (/\bcategory-video\b/.test(cls)) {
    page = 'video.html';
  } else if (/\bcategory-(travel|adventure-japan|domestic|overseas|special-travel)\b/.test(cls)) {
    page = 'travel.html';
  } else if (/\bcategory-(column|life-is-a-journey|sakigake-otokotabi|man-in-the-mirror|kings-phisique)\b/.test(cls)) {
    page = 'column.html';
  } else if (/\b(archive|search|category|tag|author)\b/.test(cls)) {
    page = 'list.html';
  } else if (/\bpage\b/.test(cls) && !/\bhome\b/.test(cls)) {
    page = 'about.html';
  }

  var css = document.createElement('link');
  css.rel = 'stylesheet';
  css.href = new URL('shared/css/mockbar.css', base).href;
  document.head.appendChild(css);

  var bar = document.createElement('nav');
  bar.className = 'mockbar';
  bar.setAttribute('aria-label', 'デザイン案の切り替え');
  [
    ['MOCK', new URL('index.html', base).href, 'mockbar__label'],
    ['A案', new URL('a/' + page, base).href],
    ['B案', new URL('b/' + page, base).href],
    ['現行', location.href, null, true]
  ].forEach(function (item) {
    var a = document.createElement('a');
    a.textContent = item[0];
    a.href = item[1];
    if (item[2]) a.className = item[2];
    if (item[3]) a.setAttribute('aria-current', 'page');
    bar.appendChild(a);
  });
  document.body.appendChild(bar);
  }
})();
