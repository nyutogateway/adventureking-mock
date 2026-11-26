/* ==========================================================
   theme.js — 白と黒の切り替え
   ・<html data-default-theme="dark|light"> が各案の初期の色
   ・選んだ色はブラウザに保存し、どのページ・どちらの案でも引き継ぐ
   ・表示前に色を決めるため、<head> で読み込む
   ========================================================== */
(function () {
  'use strict';

  var KEY = 'ak-mock-theme';
  var root = document.documentElement;
  var fallback = root.getAttribute('data-default-theme') || 'dark';

  function load() {
    try { return window.localStorage.getItem(KEY); } catch (e) { return null; }
  }

  function save(value) {
    try { window.localStorage.setItem(KEY, value); } catch (e) { /* 保存できない環境では今のページだけ切り替える */ }
  }

  var saved = load();
  root.setAttribute('data-theme', saved === 'light' || saved === 'dark' ? saved : fallback);

  // ボタンの表示：押すと切り替わる先の色を出す
  function render() {
    var current = root.getAttribute('data-theme');
    document.querySelectorAll('[data-theme-label]').forEach(function (el) {
      el.textContent = current === 'dark' ? 'White' : 'Black';
    });
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      button.setAttribute('aria-label', current === 'dark' ? '白に切り替える' : '黒に切り替える');
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    render();
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      button.addEventListener('click', function () {
        var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        save(next);
        render();
      });
    });
  });
})();
