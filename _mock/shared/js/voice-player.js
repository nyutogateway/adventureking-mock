/* ==========================================================
   voice-player.js — VOICE の出演者ページで、エピソードをその場で聴く
   ・[data-audio] のボタンを押すと再生、もう一度押すと一時停止。ほかのエピソードを押すと切り替わる
   ・ボタンの下の線（[data-audio-bar]）が聴いたところまで伸び、右に「経過 / 長さ」を出す
   ・1話が終わったら止める（勝手に次へは進まない）
   ========================================================== */
(function () {
  'use strict';

  var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-audio]'));
  if (!buttons.length) return;

  var audio = new Audio();
  audio.preload = 'none';
  var current = null;

  function fmt(sec) {
    if (!isFinite(sec)) return '--:--';
    var m = Math.floor(sec / 60), s = Math.floor(sec % 60);
    return m + ':' + (s < 10 ? '0' : '') + s;
  }

  function setState(btn, playing) {
    btn.setAttribute('aria-pressed', String(playing));
    btn.classList.toggle('is-playing', playing);
  }

  function update() {
    if (!current) return;
    var bar = current.querySelector('[data-audio-bar]');
    var time = current.querySelector('[data-audio-time]');
    var d = audio.duration;
    if (bar) bar.style.transform = 'scaleX(' + (isFinite(d) && d ? audio.currentTime / d : 0) + ')';
    if (time) time.textContent = fmt(audio.currentTime) + ' / ' + fmt(d);
  }

  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (current === btn) {
        if (audio.paused) audio.play(); else audio.pause();
        return;
      }
      if (current) {
        setState(current, false);
        current.classList.remove('is-current');
      }
      current = btn;
      current.classList.add('is-current', 'is-loading');
      var time = btn.querySelector('[data-audio-time]');
      if (time) time.textContent = 'Loading…';
      audio.src = btn.getAttribute('data-audio');
      audio.play().catch(function () {
        btn.classList.remove('is-loading');
        if (time) time.textContent = '再生できませんでした';
      });
    });
  });

  audio.addEventListener('playing', function () {
    if (!current) return;
    current.classList.remove('is-loading');
    setState(current, true);
  });
  audio.addEventListener('pause', function () { if (current) setState(current, false); });
  audio.addEventListener('ended', function () { if (current) setState(current, false); });
  audio.addEventListener('timeupdate', update);
  audio.addEventListener('loadedmetadata', update);
})();
