/* ==========================================================
   gallery.js — 記事のギャラリー（横に流れるスライダー）
   ・写真を横一列に並べ、帯ごと横に流して次の1枚へ送る
   ・最後の1枚の次は、最初の1枚の複製へ流してから、見えないように先頭へ戻す
     （巻き戻さず、いつも同じ向きに流れ続ける）
   ・左右の矢印／サムネイル／キーボードの ← → ／スワイプで操作
   ・5秒ごとに自動で次へ。画面に入っている間だけ動く
   ・「動きを減らす」設定のときは自動で送らず、流さずに切り替える
   ========================================================== */
(function () {
  'use strict';

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var INTERVAL = 5000;

  function pad(n) {
    return (n < 10 ? '0' : '') + n;
  }

  document.querySelectorAll('[data-gallery]').forEach(function (root) {
    var track = root.querySelector('.gallery__slides');
    var slides = Array.prototype.slice.call(root.querySelectorAll('.gallery__slide'));
    var thumbs = root.querySelectorAll('[data-gallery-thumb]');
    var thumbList = root.querySelector('.gallery__thumbs');
    var current = root.querySelector('[data-gallery-current]');
    var stage = root.querySelector('.gallery__stage');
    var count = slides.length;
    var pos = 0;        // 帯の位置（count は先頭の複製）
    var timer = null;
    var busy = false;
    if (!count || !track) return;

    // 先頭の1枚を複製して末尾に置く
    var clone = slides[0].cloneNode(true);
    clone.setAttribute('aria-hidden', 'true');
    clone.classList.remove('is-active');
    track.appendChild(clone);

    function moveTo(p, animate) {
      track.classList.toggle('is-jump', !animate || reduce);
      track.style.transform = 'translateX(' + (-100 * p) + '%)';
      pos = p;
    }

    function mark() {
      var index = pos % count;
      slides.forEach(function (slide, i) {
        var active = i === index;
        slide.classList.toggle('is-active', active);
        slide.setAttribute('aria-hidden', String(!active));
      });
      thumbs.forEach(function (thumb, i) {
        thumb.setAttribute('aria-current', String(i === index));
      });
      if (current) current.textContent = pad(index + 1);
      var active = thumbs[index];
      if (thumbList && active) {
        var left = active.offsetLeft - (thumbList.clientWidth - active.offsetWidth) / 2;
        thumbList.scrollTo({ left: left, behavior: reduce ? 'auto' : 'smooth' });
      }
    }

    // 帯が流れ終わったら、複製の位置にいれば見えないように先頭へ戻す
    track.addEventListener('transitionend', function (event) {
      if (event.target !== track) return;
      if (pos === count) moveTo(0, false);
      busy = false;
    });

    function next() {
      if (busy) return;
      if (pos === count) moveTo(0, false);
      busy = !reduce;
      // 位置合わせの直後に流すため、1フレーム待つ
      requestAnimationFrame(function () {
        moveTo(pos + 1, true);
        mark();
        if (reduce && pos === count) moveTo(0, false);
      });
    }

    function prev() {
      if (busy) return;
      if (pos === 0) {
        moveTo(count, false); // 先頭の複製の位置へ見えないように移ってから、ひとつ戻す
        void track.offsetWidth;
      }
      busy = !reduce;
      requestAnimationFrame(function () {
        moveTo(pos - 1, true);
        mark();
      });
    }

    function go(i) {
      if (i === pos % count) return;
      busy = !reduce;
      moveTo(i, true);
      mark();
    }

    function stop() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    function start() {
      if (reduce) return;
      stop();
      timer = setInterval(next, INTERVAL);
    }

    root.querySelector('[data-gallery-prev]').addEventListener('click', function () { prev(); start(); });
    root.querySelector('[data-gallery-next]').addEventListener('click', function () { next(); start(); });
    thumbs.forEach(function (thumb, i) {
      thumb.addEventListener('click', function () { go(i); start(); });
    });

    root.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowLeft') { prev(); start(); }
      if (event.key === 'ArrowRight') { next(); start(); }
    });

    // スワイプ
    var startX = null;
    stage.addEventListener('pointerdown', function (event) { startX = event.clientX; });
    stage.addEventListener('pointerup', function (event) {
      if (startX === null) return;
      var dx = event.clientX - startX;
      if (Math.abs(dx) > 40) { if (dx < 0) next(); else prev(); start(); }
      startX = null;
    });

    // 画面に入っている間だけ自動で送る
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        entries.forEach(function (e) { if (e.isIntersecting) start(); else stop(); });
      }, { threshold: 0.3 }).observe(root);
    }

    moveTo(0, false);
    mark();
  });
})();
