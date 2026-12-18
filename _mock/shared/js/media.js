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
        if (linkEl) {
          // 記事のない動画（YouTube だけ）は「記事を読む」を隠す
          linkEl.hidden = !button.dataset.href;
          if (button.dataset.href) linkEl.setAttribute('href', button.dataset.href);
        }
        playVideo(stage, button.dataset.yt, button.dataset.title); // 画面は動かさない（わざわざ上へ戻さない）
      });
    });
  });

  /* ---------- VIDEO の一覧：押したカードの場所で、そのまま再生する ----------
     再生できるのは1本だけ。別のカードを押すと、前のカードは写真に戻る */
  var playing = null;
  function stopInline() {
    if (!playing) return;
    playing.box.replaceWith(playing.button);
    playing = null;
  }
  document.querySelectorAll('[data-inline-video]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (location.protocol === 'file:') {
        window.open('https://www.youtube.com/watch?v=' + encodeURIComponent(button.dataset.yt), '_blank', 'noopener');
        return;
      }
      stopInline();
      var box = document.createElement('div');
      box.className = 'video-card is-playing';
      var media = document.createElement('div');
      media.className = 'video-card__media';
      var iframe = document.createElement('iframe');
      iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(button.dataset.yt) + '?autoplay=1&rel=0&playsinline=1';
      iframe.title = button.dataset.title || 'YouTube';
      iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      iframe.allowFullscreen = true;
      media.appendChild(iframe);
      box.appendChild(media);
      // 題と記事へのリンクは動画の下に（動画の上に重ねると操作のじゃまになる）
      var cap = document.createElement('p');
      cap.className = 'video-card__caption';
      cap.textContent = button.dataset.title || '';
      if (button.dataset.href) {
        var a = document.createElement('a');
        a.className = 'text-link';
        a.href = button.dataset.href;
        a.textContent = '記事を読む';
        cap.appendChild(a);
      }
      box.appendChild(cap);
      button.replaceWith(box);
      playing = { button: button, box: box };
    });
  });
  // 絞り込み・MORE STORIES で隠れたら止める
  document.addEventListener('click', function (e) {
    if (playing && e.target.closest && e.target.closest('[data-filter], [data-more]')) stopInline();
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
