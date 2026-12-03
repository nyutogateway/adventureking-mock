/* ==========================================================
   media.js — VIDEO（YouTube をその場で再生）と VOICE（ページ内プレーヤー）
   ========================================================== */
(function () {
  'use strict';

  /* ---------- VIDEO ----------
     最初はサムネイルだけを表示し、クリックしたときに iframe を読み込む。
     （YouTube を最初から埋め込むとページが重くなるため） */
  function playVideo(stage, id, title) {
    // ファイルを直接開いたとき（file://）は YouTube が埋め込みを断る（エラー153）ので、YouTube を新しいタブで開く
    if (location.protocol === 'file:') {
      window.open('https://www.youtube.com/watch?v=' + encodeURIComponent(id), '_blank', 'noopener');
      return;
    }
    var iframe = document.createElement('iframe');
    iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0';
    iframe.title = title || 'YouTube';
    iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    iframe.allowFullscreen = true;
    stage.replaceChildren(iframe);
  }

  document.querySelectorAll('[data-video]').forEach(function (root) {
    var stage = root.querySelector('[data-video-stage]');
    var titleEl = root.querySelector('[data-video-title]');
    if (!stage) return;

    stage.addEventListener('click', function (event) {
      var button = event.target.closest('[data-video-play]');
      if (button) playVideo(stage, button.dataset.yt, button.dataset.title);
    });

    root.querySelectorAll('[data-video-select]').forEach(function (button) {
      button.addEventListener('click', function () {
        root.querySelectorAll('[data-video-select]').forEach(function (b) {
          b.setAttribute('aria-current', String(b === button));
        });
        if (titleEl) titleEl.textContent = button.dataset.title;
        // VIDEO ページ：説明と記事へのリンクも差し替える
        var subEl = root.querySelector('[data-video-sub]');
        var metaEl = root.querySelector('[data-video-meta]');
        var linkEl = root.querySelector('[data-video-link]');
        if (subEl && button.dataset.sub !== undefined) subEl.textContent = button.dataset.sub;
        if (metaEl && button.dataset.meta) metaEl.textContent = button.dataset.meta;
        if (linkEl && button.dataset.href) linkEl.setAttribute('href', button.dataset.href);
        playVideo(stage, button.dataset.yt, button.dataset.title);
        // プレーヤーが画面の外なら、そこまで戻す
        var box = stage.getBoundingClientRect();
        if (box.top < 0 || box.bottom > window.innerHeight) {
          stage.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      });
    });
  });

  /* ---------- VOICE ----------
     data-src に音声ファイルの URL があれば実際に再生する。
     まだ音源がないので、空のときは 30 秒のデモとして進むだけ。 */
  function format(sec) {
    if (!isFinite(sec)) return '--:--';
    var m = Math.floor(sec / 60);
    var s = Math.floor(sec % 60);
    return m + ':' + (s < 10 ? '0' : '') + s;
  }

  document.querySelectorAll('[data-voice]').forEach(function (root) {
    var toggle = root.querySelector('[data-voice-toggle]');
    var bar = root.querySelector('[data-voice-bar]');
    var current = root.querySelector('[data-voice-current]');
    var duration = root.querySelector('[data-voice-duration]');
    var nameEl = root.querySelector('[data-voice-name]');
    var epEl = root.querySelector('[data-voice-ep]');
    var tracks = root.querySelectorAll('[data-voice-track]');

    var audio = new Audio();
    var demo = { playing: false, time: 0, length: 30, last: 0 };
    var useDemo = true;

    function render(time, length) {
      var ratio = length ? Math.min(time / length, 1) : 0;
      if (bar) bar.style.setProperty('--progress', ratio);
      if (current) current.textContent = format(time);
      if (duration) duration.textContent = format(length);
    }

    function setPlaying(playing) {
      root.classList.toggle('is-playing', playing);
      toggle.setAttribute('aria-pressed', String(playing));
      toggle.setAttribute('aria-label', playing ? '一時停止' : '再生');
    }

    function tick(now) {
      if (!demo.playing) return;
      demo.time += (now - demo.last) / 1000;
      demo.last = now;
      if (demo.time >= demo.length) {
        demo.time = 0;
        demo.playing = false;
        setPlaying(false);
      }
      render(demo.time, demo.length);
      if (demo.playing) requestAnimationFrame(tick);
    }

    function load(track) {
      tracks.forEach(function (t) { t.setAttribute('aria-current', String(t === track)); });
      if (nameEl) nameEl.textContent = track.dataset.name;
      if (epEl) epEl.textContent = track.dataset.ep;
      audio.pause();
      demo.playing = false;
      demo.time = 0;
      useDemo = !track.dataset.src;
      if (!useDemo) audio.src = track.dataset.src;
      setPlaying(false);
      render(0, useDemo ? demo.length : NaN);
    }

    toggle.addEventListener('click', function () {
      var playing = toggle.getAttribute('aria-pressed') === 'true';
      if (useDemo) {
        demo.playing = !playing;
        demo.last = performance.now();
        if (demo.playing) requestAnimationFrame(tick);
      } else if (playing) {
        audio.pause();
      } else {
        audio.play();
      }
      setPlaying(!playing);
    });

    audio.addEventListener('timeupdate', function () { render(audio.currentTime, audio.duration); });
    audio.addEventListener('loadedmetadata', function () { render(0, audio.duration); });
    audio.addEventListener('ended', function () { setPlaying(false); });

    tracks.forEach(function (track) {
      track.addEventListener('click', function () {
        load(track);
        toggle.click();
      });
    });

    if (tracks[0]) load(tracks[0]);
  });
})();
