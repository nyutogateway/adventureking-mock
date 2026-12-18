/* ==========================================================
   nav.js — メニューの開閉と、スクロール時のヘッダーの状態
   ========================================================== */
(function () {
  'use strict';

  // メニュー（ドロワー）の開閉
  document.querySelectorAll('[data-menu-toggle]').forEach(function (button) {
    var target = document.getElementById(button.getAttribute('aria-controls'));
    if (!target) return;

    function setOpen(open) {
      button.setAttribute('aria-expanded', String(open));
      target.classList.toggle('is-open', open);
      document.body.classList.toggle('is-menu-open', open);
    }

    button.addEventListener('click', function () {
      setOpen(button.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') setOpen(false);
    });

    target.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () { setOpen(false); });
    });
  });

  // スクロールしたらヘッダーに背景を付ける
  var header = document.querySelector('[data-header]');
  if (header) {
    var onScroll = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 40);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }
})();
