/* ==========================================================
   sticky-side.js — B案トップの右の列（最新号・ランキング）を画面に止める位置を決める
   ・画面に収まるときは、ヘッダーのすぐ下で止める
   ・画面より高いときは、下端が見えるところまで一緒に流れてから止める
     （sticky の top をマイナスにすると、下端で止まる）
   ========================================================== */
(function () {
  'use strict';

  var el = document.querySelector('[data-sticky-side]');
  if (!el) return;
  var header = document.querySelector('[data-header]');
  var GAP = 24;

  function update() {
    var h = header ? header.getBoundingClientRect().height : 0;
    var room = window.innerHeight - el.offsetHeight - GAP;
    el.style.setProperty('--side-top', Math.min(h + GAP, room) + 'px');
  }

  // ヘッダーの高さはスクロールで変わることがある（A案はナビが隠れる）ので、スクロールでも測り直す
  var ticking = false;
  function onScroll() {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(function () { ticking = false; update(); });
  }

  update();
  window.addEventListener('resize', update);
  window.addEventListener('load', update);
  window.addEventListener('scroll', onScroll, { passive: true });
})();
