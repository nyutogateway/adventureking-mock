/* ==========================================================
   hero-slider.js — B案トップの大きな写真（注目の記事）を、自動で切り替える
   ・写真と文字を重ねて置き、.is-active のものだけ見せる（動きは top.css）
   ・下の線を押すとその記事へ。タブが裏にあるあいだは止める
   ・「動きを減らす」設定では自動で切り替えない
   ========================================================== */
(function () {
  'use strict';

  var root = document.querySelector('[data-hero]');
  if (!root) return;

  var slides = root.querySelectorAll('[data-slide]');
  var texts = root.querySelectorAll('[data-slide-text]');
  var bars = root.querySelectorAll('[data-hero-go]');
  var current = root.querySelector('[data-hero-current]');
  var n = slides.length;
  var DURATION = 6500;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var index = 0;
  var timer = null;

  root.style.setProperty('--hero-duration', DURATION + 'ms');
  if (!reduce) root.classList.add('is-auto');

  function set(list, i, on) {
    var el = list[i];
    if (!el) return;
    el.classList.toggle('is-active', on);
    el.setAttribute('aria-hidden', on ? 'false' : 'true');
    if (on) el.removeAttribute('tabindex');
    else el.setAttribute('tabindex', '-1');
  }

  function show(next) {
    next = (next + n) % n;
    for (var i = 0; i < n; i++) {
      set(slides, i, i === next);
      set(texts, i, i === next);
      bars[i].setAttribute('aria-current', i === next ? 'true' : 'false');
    }
    index = next;
    if (current) current.textContent = (next < 9 ? '0' : '') + (next + 1);
    schedule();
  }

  function schedule() {
    window.clearTimeout(timer);
    if (reduce || document.hidden) return;
    timer = window.setTimeout(function () { show(index + 1); }, DURATION);
  }

  Array.prototype.forEach.call(bars, function (bar, i) {
    bar.addEventListener('click', function () { show(i); });
  });

  document.addEventListener('visibilitychange', schedule);
  schedule();
})();
