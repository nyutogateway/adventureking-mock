/* ==========================================================
   load-more.js — 一覧の MORE STORIES
   ・[data-more-list] の中のカードを、はじめは9本だけ出し、ボタン（[data-more]）を押すたびに9本ずつ足す
   ・絞り込み（filter.js が hidden を付け外しする）が変わったら、9本から数え直す
   ・出すものがなくなったら、ボタンを隠す
   ========================================================== */
(function () {
  'use strict';

  var STEP = 9;

  document.querySelectorAll('[data-more-list]').forEach(function (list) {
    var scope = list.parentElement;
    var button = scope.querySelector('[data-more]');
    if (!button) return;
    var items = Array.prototype.slice.call(list.children);
    var limit = STEP;

    function apply() {
      var shown = 0, rest = 0;
      items.forEach(function (item) {
        if (item.hidden) { item.classList.remove('is-over'); return; }
        if (shown < limit) {
          item.classList.remove('is-over');
          shown++;
        } else {
          item.classList.add('is-over');
          rest++;
        }
      });
      button.hidden = rest === 0;
    }

    button.addEventListener('click', function () {
      var first = items.filter(function (item) { return !item.hidden && item.classList.contains('is-over'); })[0];
      limit += STEP;
      apply();
      // 足したカードを、ふわっと出す（motion.js の .reveal の動きに任せる）
      if (first) {
        var link = first.matches('a') ? first : first.querySelector('a');
        if (link) link.focus({ preventScroll: true });
      }
    });

    // 絞り込みが変わったら、9本から数え直す
    new MutationObserver(function () {
      limit = STEP;
      apply();
    }).observe(list, { attributes: true, subtree: true, attributeFilter: ['hidden'] });

    apply();
  });
})();
