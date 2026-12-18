/* ==========================================================
   notice.js — 冒頭の下の「お知らせ」の帯（確認用）
   ・ふだんは hidden で出さない。URL の末尾に ?notice を付けたときだけ見せる
   ========================================================== */
(function () {
  'use strict';
  if (!/[?&]notice\b/.test(window.location.search)) return;
  document.querySelectorAll('[data-notice][hidden]').forEach(function (el) { el.hidden = false; });
})();
