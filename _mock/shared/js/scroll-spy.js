/* ==========================================================
   scroll-spy.js — A案トップの右の目次で、今読んでいる段を光らせる
   ・[data-spy="id"] のリンクと、同じ id の段を結ぶ
   ・画面の上から4割の線より上に頭が来ている段のうち、一番下のものを「今の段」にする
   ・最後の段は、ページの下まで来たら必ず光らせる（短くて4割の線まで届かないことがあるため）
   ========================================================== */
(function () {
  'use strict';

  var links = Array.prototype.slice.call(document.querySelectorAll('[data-spy]'));
  if (!links.length) return;

  var sections = links.map(function (a) { return document.getElementById(a.getAttribute('data-spy')); });
  var currentId = null;

  function set(id) {
    if (id === currentId) return;
    currentId = id;
    links.forEach(function (a) {
      if (a.getAttribute('data-spy') === id) a.setAttribute('aria-current', 'true');
      else a.removeAttribute('aria-current');
    });
  }

  function update() {
    var line = window.innerHeight * 0.4;
    var id = null;
    sections.forEach(function (sec) {
      if (sec && sec.getBoundingClientRect().top <= line) id = sec.id;
    });
    var last = sections[sections.length - 1];
    if (last) {
      var r = last.getBoundingClientRect();
      if (r.top < window.innerHeight && r.bottom <= window.innerHeight) id = last.id;
      if (id === last.id && r.bottom < 0) id = null; // 目次の段を通り過ぎたら消す
    }
    set(id);
  }

  var ticking = false;
  window.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(function () { ticking = false; update(); });
  }, { passive: true });
  window.addEventListener('resize', update);
  window.addEventListener('load', update);
  update();
})();
