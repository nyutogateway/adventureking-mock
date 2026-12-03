/* ==========================================================
   carousel.js — 横に並べたサムネイルのスライダー（トップの VIDEO・BACK NUMBER）
   ・左右の矢印で1枚ずつ送る
   ・端まで行ったら、反対側の端へ戻る（現行サイトの slick の infinite と同じ考え方）
   ・指やトラックパッドでの横スクロールにも対応（scroll-snap）
   ========================================================== */
(function () {
  'use strict';

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.querySelectorAll('[data-carousel]').forEach(function (root) {
    var track = root.querySelector('[data-carousel-track]') || root.querySelector('.carousel__track');
    if (!track) return;

    // data-carousel-step="page" なら、見えている幅の8割ずつ送る（トップの BACK NUMBER）
    var byPage = root.getAttribute('data-carousel-step') === 'page';

    function step() {
      if (byPage) return track.clientWidth * 0.8;
      var item = track.querySelector('li');
      if (!item) return track.clientWidth;
      var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      return item.getBoundingClientRect().width + gap;
    }

    function go(dir) {
      var max = track.scrollWidth - track.clientWidth;
      var left = track.scrollLeft + dir * step();
      // 端を越えたら、反対側の端へ
      if (dir > 0 && track.scrollLeft >= max - 2) left = 0;
      if (dir < 0 && track.scrollLeft <= 2) left = max;
      track.scrollTo({ left: left, behavior: reduce ? 'auto' : 'smooth' });
    }

    var prevBtn = root.querySelector('[data-carousel-prev]');
    var nextBtn = root.querySelector('[data-carousel-next]');
    if (prevBtn) prevBtn.addEventListener('click', function () { go(-1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { go(1); });

    // どこまで見たかを、細い線の長さで示す
    var bar = root.querySelector('[data-carousel-bar]');
    function progress() {
      if (!bar) return;
      var max = track.scrollWidth - track.clientWidth;
      var visible = track.clientWidth / track.scrollWidth;
      var ratio = max > 0 ? track.scrollLeft / max : 0;
      bar.style.setProperty('--size', visible);
      bar.style.setProperty('--pos', ratio * (1 - visible) / visible);
    }
    track.addEventListener('scroll', progress, { passive: true });
    window.addEventListener('resize', progress);
    progress();

    // マウスで操作する端末だけ、写真の上で「Play」の円がマウスについてくる
    var cursor = root.querySelector('.carousel__cursor');
    var fine = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (cursor && fine) {
      root.classList.add('has-cursor');
      track.addEventListener('pointermove', function (event) {
        var box = root.getBoundingClientRect();
        cursor.style.setProperty('--x', (event.clientX - box.left) + 'px');
        cursor.style.setProperty('--y', (event.clientY - box.top) + 'px');
      });
      track.addEventListener('pointerover', function (event) {
        cursor.classList.toggle('is-visible', !!event.target.closest('.video-thumb'));
      });
      track.addEventListener('pointerleave', function () { cursor.classList.remove('is-visible'); });
    }
  });
})();
