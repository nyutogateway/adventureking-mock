/* ==========================================================
   voice-player.js — VOICE の出演者ページで、エピソードをその場で聴く
   ・丸いボタンで再生／一時停止。ほかのエピソードを押すと切り替わる
   ・題の下の波形：聴いたところまで太い線になる。押す・なぞるとその位置へ（矢印キーで5秒ずつ）
   ・長さは再生前から出す（「8 min」）
   ・再生中に画面を下へ進めると、下に小さなプレーヤーが出て、プロフィールや記事を読みながら聴ける
   ・1話が終わったら止める（勝手に次へは進まない）
   ========================================================== */
(function () {
  'use strict';

  var eps = Array.prototype.slice.call(document.querySelectorAll('[data-ep]'));
  if (!eps.length) return;

  var BARS = 72;
  var audio = new Audio();
  audio.preload = 'none';
  var current = null;

  function fmt(sec) {
    if (!isFinite(sec)) return '--:--';
    var m = Math.floor(sec / 60), s = Math.floor(sec % 60);
    return m + ':' + (s < 10 ? '0' : '') + s;
  }

  // 題から決まる、毎回同じ形の波形（実際の音の波形ではなく、見た目のため）
  function drawWave(wave, seed) {
    var h = 0;
    for (var i = 0; i < seed.length; i++) h = (h * 31 + seed.charCodeAt(i)) >>> 0;
    var html = '';
    for (var b = 0; b < BARS; b++) {
      h = (h * 1103515245 + 12345) >>> 0;
      var r = (h >>> 8) / 16777216;
      var env = 0.55 + 0.45 * Math.sin((b / BARS) * Math.PI * 3 + seed.length); // ゆるい山と谷
      var v = Math.max(0.12, Math.min(1, 0.25 + r * 0.6 * env + 0.2 * env));
      html += '<i style="--h:' + v.toFixed(2) + '"></i>';
    }
    wave.innerHTML = html;
  }

  function ratio() {
    var d = audio.duration;
    return isFinite(d) && d ? audio.currentTime / d : 0;
  }

  function paint(ep, r) {
    var bars = ep.querySelectorAll('[data-audio-wave] i');
    var n = Math.round(r * bars.length);
    for (var i = 0; i < bars.length; i++) bars[i].classList.toggle('is-on', i < n);
    var wave = ep.querySelector('[data-audio-wave]');
    if (wave) wave.setAttribute('aria-valuenow', String(Math.round(r * 100)));
  }

  /* ---------- 画面の下の小さなプレーヤー ---------- */
  var heroImg = document.querySelector('.vg-hero__photo img');
  var nameEl = document.querySelector('.vg-hero__name');
  var mini = document.createElement('div');
  mini.className = 'vg-mini';
  mini.setAttribute('aria-hidden', 'true');
  mini.innerHTML =
    '<span class="vg-mini__photo">' + (heroImg ? '<img src="' + heroImg.getAttribute('src') + '" alt="">' : '') + '</span>' +
    '<span class="vg-mini__text"><span class="vg-mini__name"></span><span class="vg-mini__title"></span></span>' +
    '<span class="vg-mini__time"></span>' +
    '<button class="vg-mini__btn" type="button" tabindex="-1" aria-label="一時停止"><span class="vg-ep__icon"><svg class="vg-ep__i-play" width="14" height="14" viewBox="0 0 12 12"><path d="M2 1l9 5-9 5z" fill="currentColor"/></svg><svg class="vg-ep__i-pause" width="14" height="14" viewBox="0 0 12 12"><path d="M2 1h3v10H2zM7 1h3v10H7z" fill="currentColor"/></svg></span></button>' +
    '<span class="vg-mini__bar"><span></span></span>';
  document.body.appendChild(mini);
  var miniName = mini.querySelector('.vg-mini__name');
  var miniTitle = mini.querySelector('.vg-mini__title');
  var miniTime = mini.querySelector('.vg-mini__time');
  var miniBar = mini.querySelector('.vg-mini__bar span');
  var miniBtn = mini.querySelector('.vg-mini__btn');
  if (nameEl) miniName.textContent = nameEl.textContent;
  miniBtn.addEventListener('click', function () { if (audio.paused) audio.play(); else audio.pause(); });

  var epsInView = true;
  function showMini() {
    var on = !!current && !epsInView && (!audio.paused || current.classList.contains('is-started'));
    mini.classList.toggle('is-shown', on);
    mini.setAttribute('aria-hidden', String(!on));
    miniBtn.tabIndex = on ? 0 : -1;
  }
  if ('IntersectionObserver' in window) {
    var list = document.querySelector('.vg-eps') || eps[0];
    new IntersectionObserver(function (entries) {
      epsInView = entries[0].isIntersecting;
      showMini();
    }).observe(list);
  }

  function update() {
    if (!current) return;
    var r = ratio();
    paint(current, r);
    var time = current.querySelector('[data-audio-time]');
    var dur = current.querySelector('[data-audio-dur]');
    if (time) time.textContent = fmt(audio.currentTime);
    if (dur && isFinite(audio.duration)) dur.textContent = fmt(audio.duration);
    miniTime.textContent = fmt(audio.currentTime) + ' / ' + fmt(audio.duration);
    miniBar.style.transform = 'scaleX(' + r + ')';
  }

  function setPlaying(playing) {
    eps.forEach(function (ep) {
      var on = ep === current && playing;
      ep.classList.toggle('is-playing', on);
      var b = ep.querySelector('[data-audio]');
      b.setAttribute('aria-pressed', String(on));
    });
    mini.classList.toggle('is-playing', playing);
    miniBtn.setAttribute('aria-label', playing ? '一時停止' : '再生');
    document.documentElement.classList.toggle('is-voice-playing', playing);
    showMini();
  }

  function select(ep, autoplay) {
    if (current === ep) return;
    if (current) current.classList.remove('is-current', 'is-loading');
    current = ep;
    ep.classList.add('is-current', 'is-started');
    var t = ep.querySelector('.vg-ep__title');
    miniTitle.textContent = t ? t.textContent : '';
    audio.src = ep.querySelector('[data-audio]').getAttribute('data-audio');
    if (autoplay) play();
  }

  function play() {
    current.classList.add('is-loading');
    audio.play().catch(function () {
      current.classList.remove('is-loading');
      var dur = current.querySelector('[data-audio-dur]');
      if (dur) dur.textContent = '再生できませんでした';
    });
  }

  eps.forEach(function (ep) {
    var btn = ep.querySelector('[data-audio]');
    var wave = ep.querySelector('[data-audio-wave]');
    var t = ep.querySelector('.vg-ep__title');
    if (wave) drawWave(wave, (t ? t.textContent : '') + btn.getAttribute('data-audio'));

    // 長さだけ先に読む（音そのものは押すまで読まない）
    var probe = new Audio();
    probe.preload = 'metadata';
    probe.addEventListener('loadedmetadata', function () {
      var dur = ep.querySelector('[data-audio-dur]');
      if (dur && current !== ep && isFinite(probe.duration)) dur.textContent = Math.max(1, Math.round(probe.duration / 60)) + ' min';
      probe.removeAttribute('src');
    });
    probe.src = btn.getAttribute('data-audio');

    btn.addEventListener('click', function () {
      if (current === ep) {
        if (audio.paused) play(); else audio.pause();
        return;
      }
      select(ep, true);
    });

    if (!wave) return;
    function seekTo(clientX) {
      var rect = wave.getBoundingClientRect();
      var r = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
      if (current !== ep) select(ep, true);
      var go = function () { audio.currentTime = r * audio.duration; update(); };
      if (isFinite(audio.duration) && audio.duration) go();
      else audio.addEventListener('loadedmetadata', go, { once: true });
      paint(ep, r);
    }
    var dragging = false;
    wave.addEventListener('pointerdown', function (e) {
      dragging = true;
      wave.setPointerCapture(e.pointerId);
      seekTo(e.clientX);
    });
    wave.addEventListener('pointermove', function (e) { if (dragging) seekTo(e.clientX); });
    wave.addEventListener('pointerup', function () { dragging = false; });
    wave.addEventListener('pointercancel', function () { dragging = false; });
    wave.addEventListener('keydown', function (e) {
      if (current !== ep || !isFinite(audio.duration)) return;
      if (e.key === 'ArrowRight') audio.currentTime = Math.min(audio.duration, audio.currentTime + 5);
      else if (e.key === 'ArrowLeft') audio.currentTime = Math.max(0, audio.currentTime - 5);
      else return;
      e.preventDefault();
      update();
    });
  });

  audio.addEventListener('playing', function () {
    if (current) current.classList.remove('is-loading');
    setPlaying(true);
  });
  audio.addEventListener('pause', function () { setPlaying(false); });
  audio.addEventListener('ended', function () { setPlaying(false); });
  audio.addEventListener('timeupdate', update);
  audio.addEventListener('loadedmetadata', update);
})();
