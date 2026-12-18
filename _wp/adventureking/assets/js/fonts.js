/* ==========================================================
   fonts.js — Adobe Fonts（現行サイトと同じキット tbz1fxf）を読み込む
   収録：Linotype Didot（英字）／A-OTF リュウミン Pr6N（和文）
   現行の header.php に直書きされているスクリプトを、外部ファイルに分けたもの
   ========================================================== */
(function (d) {
  var config = { kitId: 'tbz1fxf', scriptTimeout: 3000, async: true };
  var h = d.documentElement;
  var t = setTimeout(function () {
    h.className = h.className.replace(/\bwf-loading\b/g, '') + ' wf-inactive';
  }, config.scriptTimeout);
  var tk = d.createElement('script');
  var f = false;
  var s = d.getElementsByTagName('script')[0];
  h.className += ' wf-loading';
  tk.src = 'https://use.typekit.net/' + config.kitId + '.js';
  tk.async = true;
  tk.onload = tk.onreadystatechange = function () {
    var a = this.readyState;
    if (f || (a && a !== 'complete' && a !== 'loaded')) return;
    f = true;
    clearTimeout(t);
    try { window.Typekit.load(config); } catch (e) {}
  };
  s.parentNode.insertBefore(tk, s);
})(document);
