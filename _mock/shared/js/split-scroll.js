/* ==========================================================
   split-scroll.js — ヘッダーの高さを測って --header-h に入れる（右の記事を「ヘッダー＋右＝画面の高さ」にするため）
   ・B案トップの INTERVIEW（[data-isplit]）では、左の一覧をどこまで読んだかを --isplit-progress（0〜1）に入れる
   ========================================================== */
(function () {
  'use strict';

  var root = document.documentElement;
  var header = document.querySelector('[data-header]') || document.querySelector('.site-header');
  var splits = document.querySelectorAll('[data-isplit]');

  function measure() {
    if (header) root.style.setProperty('--header-h', header.getBoundingClientRect().height + 'px');
    update();
  }

  function update() {
    var vh = window.innerHeight;
    Array.prototype.forEach.call(splits, function (el) {
      var r = el.getBoundingClientRect();
      var total = r.height - vh;
      var p = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 0;
      el.style.setProperty('--isplit-progress', p.toFixed(4));
    });
  }

  var ticking = false;
  if (splits.length) {
    window.addEventListener('scroll', function () {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () { ticking = false; update(); });
    }, { passive: true });
  }
  window.addEventListener('resize', measure);
  window.addEventListener('load', measure);
  measure();
})();
