/* ==========================================================
   scroll-feel.js — 先を読みたくなる、静かな手がかり
   ・ヘッダーのすぐ下に、読み進めた分だけ伸びる 1px の線（全ページ）
   ========================================================== */
(function () {
  'use strict';

  var doc = document.documentElement;

  // 読み進めた分の線
  var line = document.createElement('div');
  line.className = 'read-line';
  line.setAttribute('aria-hidden', 'true');
  document.body.appendChild(line);
  var ticking = false;
  function update() {
    ticking = false;
    var max = doc.scrollHeight - window.innerHeight;
    line.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, window.scrollY / max) : 0) + ')';
  }
  window.addEventListener('scroll', function () {
    if (!ticking) { ticking = true; requestAnimationFrame(update); }
  }, { passive: true });
  window.addEventListener('resize', update);
  update();

})();
