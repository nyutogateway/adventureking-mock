/* ==========================================================
   page-transition.js — ページを移るときのつなぎの動き
   ・リンクを押すと <html> に .pt-out を付け、幕が下りきってから移動する
   ・移った先では .pt-in（幕が下りた状態）から .pt-in-go（幕が上がる）へ切り替える
   ・幕の見た目と長さは各案の motion.css（--pt-out が移動までの待ち時間）
   ・表示前に幕を下ろしておくため、<head> で読み込む
   ========================================================== */
(function () {
  'use strict';

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;

  var KEY = 'ak-mock-pt';
  var root = document.documentElement;

  function store(value) {
    try {
      if (value) window.sessionStorage.setItem(KEY, '1');
      else window.sessionStorage.removeItem(KEY);
    } catch (e) { /* 保存できない環境では、移った先の幕上げだけ省く */ }
  }

  function arrived() {
    try { return window.sessionStorage.getItem(KEY) === '1'; } catch (e) { return false; }
  }

  // ---------- 移った先：幕が下りた状態から始めて、上げる ----------
  if (arrived()) {
    store(false);
    root.classList.add('pt-in');
    document.addEventListener('DOMContentLoaded', function () {
      window.requestAnimationFrame(function () {
        window.requestAnimationFrame(function () {
          root.classList.add('pt-in-go');
          root.classList.remove('pt-in');
          window.setTimeout(function () { root.classList.remove('pt-in-go'); }, 1400);
        });
      });
    });
  }

  // ---------- 移る前：幕を下ろしてから移動 ----------
  function duration() {
    var v = window.getComputedStyle(root).getPropertyValue('--pt-out').trim();
    var n = parseFloat(v);
    if (isNaN(n)) return 0;
    return /ms$/.test(v) ? n : n * 1000;
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.hasAttribute('download') || a.hasAttribute('data-no-transition')) return;
    if (a.target && a.target !== '_self') return;

    var url;
    try { url = new URL(a.getAttribute('href'), window.location.href); } catch (err) { return; }
    if (url.protocol !== window.location.protocol || url.host !== window.location.host) return;
    // 同じページ内（#へのリンク）は普通にスクロール
    if (url.pathname === window.location.pathname && url.search === window.location.search) return;
    // ページ（.html か / で終わるもの）だけ。画像や PDF へのリンクは対象外
    if (!/(\.html?|\/)$/.test(url.pathname)) return;

    var wait = duration();
    if (!wait) return;

    e.preventDefault();
    store(true);
    root.classList.add('pt-out');
    window.setTimeout(function () { window.location.href = url.href; }, wait);
  });

  // 戻るボタンで戻ってきたとき（ページが保存されていた場合）、幕を外す
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) {
      store(false);
      root.classList.remove('pt-out', 'pt-in', 'pt-in-go');
    }
  });
})();
