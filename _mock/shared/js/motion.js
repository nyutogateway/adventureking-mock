/* ==========================================================
   motion.js — スクロールに合わせた表示アニメーションと、写真の視差（パララックス）
   ・画面に入った要素に .is-inview を付ける（動きそのものは各案の motion.css）
   ・画面の外へ出た要素は元に戻し、戻ってきたら同じ動きでもう一度出す（上から戻るときは上から下へ）
   ・「動きを減らす」設定の端末と、IntersectionObserver がない環境では何もしない
   ========================================================== */
(function () {
  'use strict';

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce || !('IntersectionObserver' in window)) return;

  var root = document.documentElement;
  root.classList.add('has-motion');

  // ふわっと出す対象（入れ子にならないものだけ）
  var TARGETS = [
    '.sec-head', '.chips', '.tabs', '.ed-head', '.voice-head',
    '.video-feature', '.video-filter', '.video-grid__item',
    '.piece', '.isplit__list > li', '.index-list > li', '.contents > li', '.lslide', '.latest-cat', '.latest-band__head', '.latest-band__list', '.feature', '.sublinks', '.connect > *', '.video-list',
    '.card', '.row', '.cover-item',
    '.post-photo', '.post-heading', '.post-body > p', '.post-meta',
    '.chat__turn', '.post-closing', '.profile', '.info', '.pager',
    '.voice-block', '.media-voice', '.video-block', '.media-video',
    '.follow', '.members', '.panel',
    '.list-head .container', '.view-more', '.load-more', '.pagination',
    '.about-block__inner', '.history__item', '.about-covers__flow', '.bn-year__title',
    '.post-side__block', '.post-gallery__title', '.slider__track', '.marquee', '.carousel',
    '.voice-guests > li', '.voice-flow', '.vg-section__head', '.vg-profile__body', '.vg-photos > li', '.vg-others__more'
  ];

  // 2回目以降も同じ動きにする：画面の外へ出た要素は「出る前」に戻し、戻ってきたらもう一度出す。
  // 下から入るときは下から上へ、上から入るとき（上へスクロールして戻るとき）は .from-above を付けて上から下へ出す
  var timers = new WeakMap();

  var observer = new IntersectionObserver(function (entries) {
    var order = 0;
    entries.forEach(function (entry) {
      var el = entry.target;
      if (!entry.isIntersecting) {
        // 画面の外に出たら戻す（画面の外なので、戻る動きは見えない）。どちら側に出たかで、次に出る向きを決める
        if (el.classList.contains('is-inview')) {
          window.clearTimeout(timers.get(el));
          el.classList.remove('is-inview', 'is-done');
          el.style.removeProperty('--reveal-delay');
        }
        el.classList.toggle('from-above', entry.boundingClientRect.bottom <= 0);
        return;
      }
      if (el.classList.contains('is-inview')) return;
      // 同時に画面に入ったものは、少しずつずらして出す（待たせないよう短めに）
      el.style.setProperty('--reveal-delay', Math.min(order++, 4) * 60 + 'ms');
      el.classList.add('is-inview');
      // 出し終わったら遅れを外し、.is-done を付ける（hover の動きに出るときの遅れが残らないように）
      timers.set(el, window.setTimeout(function () {
        el.style.removeProperty('--reveal-delay');
        el.classList.add('is-done');
      }, 2000));
    });
  // 画面に入る少し手前で動き始める（写真が出てくるのを待たせない）
  }, { rootMargin: '0px 0px 10% 0px', threshold: 0 });

  // 背の高い段（LATEST）は、手前で動き始めると見えないうちに終わってしまうので、1割ほど見えたらすぐ出す（待たせると、出る前にスクロールされてしまう）
  var TALL = '.lslide';
  var tallObserver = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      var el = entry.target;
      if (!entry.isIntersecting) {
        el.classList.remove('is-inview', 'is-done');
        window.clearTimeout(timers.get(el));
        el.classList.toggle('from-above', entry.boundingClientRect.bottom <= 0);
        return;
      }
      if (entry.intersectionRatio < 0.1 || el.classList.contains('is-inview')) return;
      el.classList.add('is-inview');
      timers.set(el, window.setTimeout(function () { el.classList.add('is-done'); }, 1200));
    });
  }, { threshold: [0, 0.1] });

  document.querySelectorAll(TARGETS.join(',')).forEach(function (el) {
    // 冒頭（ファーストビュー）の中のものは、読み込み時のアニメーションに任せる
    if (el.closest('.hero, .cover-hero, .post-hero, .about-hero, .vg-hero, .list-head--mag, .mockbar')) return;
    // 横スクロールの中のカードは、画面に入らないまま残ることがあるので対象外（スライダー全体で出す）
    if (el.parentElement && el.parentElement.closest('.slider__track, .marquee, .carousel, .pin__view, .voice-flow')) return;
    // 親がすでに対象なら二重にしない
    var parent = el.parentElement && el.parentElement.closest('.reveal');
    if (parent) return;
    el.classList.add('reveal');
    (el.matches(TALL) ? tallObserver : observer).observe(el);
  });

  // 読み込み時（ファーストビュー）
  // ページ移動の幕が上がる途中なら、少し待ってから始める（page-transition.js）
  var entering = root.classList.contains('pt-in') || root.classList.contains('pt-in-go');
  window.requestAnimationFrame(function () {
    window.requestAnimationFrame(function () {
      window.setTimeout(function () { root.classList.add('is-loaded'); }, entering ? 200 : 0);
    });
  });

  // ---------- 視差：写真をスクロールより少し遅く動かす ----------
  var layers = Array.prototype.slice.call(
    document.querySelectorAll('.post-hero__media img, .card--panorama .card__media img, .post-photo--full img, .feature__media img')
  );
  if (!layers.length) return;

  var ticking = false;
  function update() {
    var vh = window.innerHeight;
    layers.forEach(function (img) {
      var box = img.parentElement.getBoundingClientRect();
      if (box.bottom < -200 || box.top > vh + 200) return;
      var progress = (box.top + box.height / 2 - vh / 2) / vh; // 画面中央で 0
      img.style.setProperty('--parallax', (progress * -48).toFixed(1) + 'px');
    });
    ticking = false;
  }
  function onScroll() {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(update);
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  update();
})();
