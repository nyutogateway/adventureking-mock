/* ==========================================================
   search.js — サイト内検索（モック）
   ・search.html に全記事を隠して並べておき、?s= の言葉で絞り込んで出す
   ・言葉はスペースで区切ると、すべてを含む記事だけを出す（大文字・小文字は区別しない）
   ・検索ページの入力欄は、打つたびにその場で絞り込む
   ========================================================== */
(function () {
  'use strict';

  var scope = document.querySelector('[data-search-scope]');
  if (!scope) return;
  var list = scope.querySelector('[data-search-list]');
  var input = scope.querySelector('[data-search-input]');
  var status = scope.querySelector('[data-search-status]');
  var items = Array.prototype.slice.call(list.children);

  function normalize(s) {
    // 全角英数字を半角に、大文字を小文字に
    return (s || '').replace(/[Ａ-Ｚａ-ｚ０-９]/g, function (c) {
      return String.fromCharCode(c.charCodeAt(0) - 0xfee0);
    }).toLowerCase().trim();
  }

  function run(q) {
    var words = normalize(q).split(/[\s　]+/).filter(Boolean);
    var shown = 0;
    items.forEach(function (item) {
      var text = normalize(item.getAttribute('data-search'));
      var hit = words.length > 0 && words.every(function (w) { return text.indexOf(w) !== -1; });
      item.hidden = !hit;
      item.classList.remove('is-mid');
      if (hit) {
        if (shown % 3 === 1) item.classList.add('is-mid');
        item.classList.add('is-inview', 'is-done');
        shown++;
      }
    });
    var en = document.documentElement.lang === 'en';
    if (!words.length) {
      status.textContent = en ? 'Enter a keyword to search.' : 'キーワードを入れて検索してください。';
    } else if (shown) {
      status.innerHTML = en
        ? '<span>' + shown + (shown === 1 ? ' story' : ' stories') + '</span> for “<strong></strong>”'
        : '「<strong></strong>」の記事　<span>' + shown + '件</span>';
      status.querySelector('strong').textContent = q.trim();
    } else {
      status.innerHTML = en
        ? 'No stories found for “<strong></strong>”. Try another word.'
        : '「<strong></strong>」に合う記事は見つかりませんでした。別の言葉で探してみてください。';
      status.querySelector('strong').textContent = q.trim();
    }
  }

  // 言語を切り替えたら、結果の一文を出し直す（lang.js）
  document.addEventListener('ak:langchange', function () { run(input.value); });

  var q = new URLSearchParams(location.search).get('s') || '';
  input.value = q;
  run(q);

  input.addEventListener('input', function () {
    run(input.value);
    var url = new URL(location.href);
    if (input.value.trim()) url.searchParams.set('s', input.value.trim());
    else url.searchParams.delete('s');
    history.replaceState(null, '', url);
  });
})();
