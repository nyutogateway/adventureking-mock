/* ==========================================================
   stack.js — 最新号の表紙と記事の写真を重ね、めくるように次の記事を前に出す（A案トップの1画面目）
   ・各表紙に「奥行き」--d（0＝正面）を付け、見た目は CSS で決める
   ・4秒ごとに、正面の表紙が横へめくれて一番後ろへ回る
   ・正面が最新号のときと、過去の号のときで、右側の文字を切り替える
   ・「動きを減らす」設定のときはめくらない
   ========================================================== */
(function () {
  'use strict';

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var LEAVE = 700; // めくれて抜ける時間（CSS の transition と合わせる）

  document.querySelectorAll('[data-stack]').forEach(function (root) {
    var cards = Array.prototype.slice.call(root.querySelectorAll('.stack__card'));
    if (cards.length < 2) return;
    var order = cards.slice(); // order[0] が正面

    function render() {
      order.forEach(function (card, depth) {
        card.style.setProperty('--d', depth);
        card.style.zIndex = String(order.length - depth);
        card.classList.toggle('is-front', depth === 0);
        card.classList.toggle('is-deep', depth > 3); // 4冊目より奥は見せない
        card.setAttribute('tabindex', depth === 0 ? '0' : '-1');
        card.setAttribute('aria-hidden', String(depth !== 0));
      });
      describe(order[0]);
    }

    // 右の説明（カテゴリ・タイトル・キャッチ・リンク）を、正面のカードの内容にする
    var text = root.querySelector('.cover-hero__text');
    var first = true;
    function describe(card) {
      function apply() {
        root.querySelector('[data-stack-label]').textContent = card.dataset.label || '';
        root.querySelector('[data-stack-title]').textContent = card.dataset.title || '';
        root.querySelector('[data-stack-sub]').textContent = card.dataset.sub || '';
        root.querySelector('[data-stack-link]').setAttribute('href', card.getAttribute('href'));
        text.classList.remove('is-changing');
      }
      if (first) { first = false; apply(); return; }
      text.classList.add('is-changing');
      setTimeout(apply, 350);
    }

    function flip() {
      var front = order[0];
      front.classList.add('is-leaving');
      setTimeout(function () {
        order.push(order.shift());
        // 抜けた表紙は、見えない状態で一番後ろへ戻してから、ふつうの重なりに入れる
        front.classList.add('is-returning');
        front.classList.remove('is-leaving');
        render();
        requestAnimationFrame(function () {
          requestAnimationFrame(function () { front.classList.remove('is-returning'); });
        });
      }, LEAVE);
    }

    render();
    if (reduce) return;

    // 最新号が正面のときは長めに見せ、過去の号はテンポよくめくる
    var timer = null;
    function schedule() {
      var wait = order[0] === cards[0] ? 7000 : 4500; // 最初のカード＝最新号
      timer = setTimeout(function () { flip(); schedule(); }, wait);
    }
    function start() { if (!timer) schedule(); }
    function stop() { clearTimeout(timer); timer = null; }

    // 画面に入っている間だけめくる
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        entries.forEach(function (e) { if (e.isIntersecting) start(); else stop(); });
      }, { threshold: 0.3 }).observe(root);
    } else {
      start();
    }
  });
})();
