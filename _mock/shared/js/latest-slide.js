/* ==========================================================
   latest-slide.js — B案トップの LATEST を、カテゴリごとに切り替える（OCEANS の SPECIAL のような動き）
   ・背景：前の写真はすぐ消え、新しい写真が右端から左へ広がりながら出る（.is-prev は消す側）
   ・カテゴリ名は枠の中で横に送り、記事3本は右から1本ずつ出る（動きは top.css）
   ・左右の矢印で前後へ。画面に見えている間は5秒ごとに次へ進む（矢印を押したら、そこから数え直す）
   ・「動きを減らす」設定では自動で進めない
   ========================================================== */
(function () {
  'use strict';

  var root = document.querySelector('[data-lslide]');
  if (!root) return;

  var bgs = root.querySelectorAll('.lslide__bg-item');
  var titles = root.querySelectorAll('.lslide__title');
  var sets = root.querySelectorAll('.lslide__set');
  var current = root.querySelector('[data-lslide-current]');
  var n = sets.length;
  var DURATION = 5000;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var index = 0;
  var timer = null;
  var inView = true;

  root.style.setProperty('--lslide-duration', DURATION + 'ms');
  if (!reduce) root.classList.add('is-auto');

  // dir：1 = 次へ（新しいカテゴリ名は右から入り、前のものは左へ抜ける）、-1 = 前へ（逆向き）
  function show(next, dir) {
    dir = dir || 1;
    next = (next + n) % n;
    if (next === index) return;
    Array.prototype.forEach.call(bgs, function (el, i) {
      el.classList.toggle('is-prev', i === index);
      el.classList.toggle('is-on', i === next);
    });
    // カテゴリ名：入るものを反対側に置き直してから送る（OCEANS と同じ、枠の中の横送り）
    var enter = titles[next];
    var leave = titles[index];
    if (enter) {
      enter.style.transition = 'none';
      enter.style.transform = 'translateX(' + (dir * 100) + '%)';
      void enter.offsetWidth;
      enter.style.transition = '';
      enter.style.transform = '';
    }
    if (leave) leave.style.transform = 'translateX(' + (-dir * 100) + '%)';
    Array.prototype.forEach.call(titles, function (el, i) {
      if (i !== next && i !== index) el.style.transform = '';
    });
    [titles, sets].forEach(function (list) {
      Array.prototype.forEach.call(list, function (el, i) {
        var on = i === next;
        el.classList.toggle('is-active', on);
        el.setAttribute('aria-hidden', on ? 'false' : 'true');
      });
    });
    Array.prototype.forEach.call(sets, function (set, i) {
      set.querySelectorAll('a').forEach(function (a) {
        if (i === next) a.removeAttribute('tabindex');
        else a.setAttribute('tabindex', '-1');
      });
    });
    index = next;
    if (current) current.textContent = (next < 9 ? '0' : '') + (next + 1);
    // 進み具合の線を最初から伸ばし直す
    root.classList.remove('is-running');
    void root.offsetWidth;
    root.classList.add('is-running');
    schedule();
  }

  function schedule() {
    window.clearTimeout(timer);
    if (reduce || !inView || document.hidden) return;
    timer = window.setTimeout(function () { show(index + 1, 1); }, DURATION);
  }

  root.querySelector('[data-lslide-prev]').addEventListener('click', function () { show(index - 1, -1); });
  root.querySelector('[data-lslide-next]').addEventListener('click', function () { show(index + 1, 1); });

  // 画面に見えている間だけ進める（見えないところで勝手に進まないように）
  if ('IntersectionObserver' in window) {
    inView = false;
    new IntersectionObserver(function (entries) {
      inView = entries[0].isIntersecting;
      if (inView) {
        root.classList.remove('is-running');
        void root.offsetWidth;
        root.classList.add('is-running');
      }
      schedule();
    }, { threshold: 0.3 }).observe(root);
  }
  document.addEventListener('visibilitychange', schedule);

  root.classList.add('is-running');
  schedule();
})();
