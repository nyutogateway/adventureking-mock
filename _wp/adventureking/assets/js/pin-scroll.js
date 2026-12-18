/* ==========================================================
   pin-scroll.js — 段ごと画面に固定し、中身だけをスクロールで動かす（マダムフィガロ式）
   ・[data-pin="y"]：右の大きな記事は止めたまま、左の一覧が上へ流れる
   ・段の高さを「画面1枚分＋動かす距離」にのばし、その間だけ中身を sticky で止める
   ・PC（1024px 以上）のときだけ。スマホと「動きを減らす」設定では、ふつうに並べる
   ========================================================== */
(function () {
  'use strict';

  var els = document.querySelectorAll('[data-pin]');
  if (!els.length) return;

  var mq = window.matchMedia('(min-width: 1024px)');
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var header = document.querySelector('[data-header]');

  var items = Array.prototype.map.call(els, function (el) {
    return {
      el: el,
      axis: el.getAttribute('data-pin'),
      // 縦に何 px 進むと中身が 1px 動くか（小さいほど早く抜ける）
      speed: parseFloat(el.getAttribute('data-pin-speed')) || 1,
      sticky: el.querySelector('[data-pin-sticky]'),
      view: el.querySelector('[data-pin-view]'),
      track: el.querySelector('[data-pin-track]'),
      dist: 0,
      top: 0
    };
  });

  function measure() {
    var h = header ? header.getBoundingClientRect().height : 0;
    items.forEach(function (it) {
      it.el.style.height = '';
      it.track.style.transform = '';
      it.dist = 0;
      if (!mq.matches || reduce) {
        it.el.classList.remove('is-pinned');
        return;
      }
      it.el.style.setProperty('--pin-top', h + 'px');
      it.el.classList.add('is-pinned');
      it.top = h;
      it.dist = it.axis === 'x'
        ? it.track.scrollWidth - it.view.clientWidth
        : it.track.scrollHeight - it.view.clientHeight;
      if (it.dist <= 0) {
        it.dist = 0;
        return;
      }
      it.el.style.height = (it.sticky.offsetHeight + it.dist * it.speed) + 'px';
    });
    update();
  }

  function update() {
    items.forEach(function (it) {
      if (!it.dist) return;
      var r = it.el.getBoundingClientRect();
      var p = Math.min(1, Math.max(0, (it.top - r.top) / (it.dist * it.speed)));
      var v = -p * it.dist;
      it.track.style.transform = it.axis === 'x'
        ? 'translate3d(' + v + 'px, 0, 0)'
        : 'translate3d(0, ' + v + 'px, 0)';
      it.el.style.setProperty('--pin-progress', p.toFixed(4));
    });
  }

  var ticking = false;
  window.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(function () { ticking = false; update(); });
  }, { passive: true });

  var timer = null;
  function remeasure() {
    window.clearTimeout(timer);
    timer = window.setTimeout(measure, 120);
  }
  window.addEventListener('resize', remeasure);
  window.addEventListener('load', measure);
  if (mq.addEventListener) mq.addEventListener('change', measure);
  // 写真が読み込まれて高さが変わったら測り直す
  Array.prototype.forEach.call(document.querySelectorAll('[data-pin] img'), function (img) {
    if (!img.complete) img.addEventListener('load', remeasure, { once: true });
  });

  measure();
})();
