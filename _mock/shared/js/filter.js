/* ==========================================================
   filter.js — 一覧の絞り込み（VIDEO ページのカテゴリなど）
   ・[data-filter-group] のボタン（data-filter）で、[data-filter-list] の中の
     data-cat が合うものだけを表示する
   ・表示中のものに、3列の真ん中を示す .is-mid を付け直す（一段下げる配置用）
   ========================================================== */
(function () {
  'use strict';

  document.querySelectorAll('[data-filter-group]').forEach(function (group) {
    var scope = group.closest('[data-filter-scope]') || document;
    var list = scope.querySelector('[data-filter-list]');
    if (!list) return;
    var items = Array.prototype.slice.call(list.children);
    var buttons = group.querySelectorAll('[data-filter]');
    list.classList.add('is-filterable');

    function apply(key) {
      var shown = 0;
      items.forEach(function (item) {
        var hit = key === 'all' || item.getAttribute('data-cat') === key;
        item.hidden = !hit;
        item.classList.remove('is-mid');
        if (hit) {
          if (shown % 3 === 1) item.classList.add('is-mid');
          shown++;
        }
      });
      buttons.forEach(function (b) {
        b.setAttribute('aria-pressed', String(b.getAttribute('data-filter') === key));
      });
    }

    buttons.forEach(function (b) {
      b.addEventListener('click', function () { apply(b.getAttribute('data-filter')); });
    });
    apply('all');
  });
})();

/* 扉の目次（B案）：連載の名前を押すと、下の一覧をその連載で絞り込んでから、一覧まで下りる */
(function () {
  'use strict';
  document.querySelectorAll('[data-filter-jump]').forEach(function (b) {
    b.addEventListener('click', function () {
      var key = b.getAttribute('data-filter-jump');
      var tab = document.querySelector('[data-filter-group] [data-filter="' + key + '"]');
      if (tab) tab.click();
      var top = document.getElementById('list-top');
      if (top) top.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });
})();
