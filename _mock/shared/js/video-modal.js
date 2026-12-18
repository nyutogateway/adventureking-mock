/* ==========================================================
   video-modal.js — 映像をポップアップで再生する（現行サイトの colorbox と同じ動き）
   ・[data-modal-video] を押すと、画面の上に窓を開いて YouTube を再生
   ・窓の下に「タイトル　記事はこちら」のリンク
   ・×／背景のクリック／Esc で閉じる（閉じたら再生も止める）
   ========================================================== */
(function () {
  'use strict';

  var buttons = document.querySelectorAll('[data-modal-video]');
  if (!buttons.length || typeof HTMLDialogElement === 'undefined') return;

  // 窓はページに1つだけ作る
  var dialog = document.createElement('dialog');
  dialog.className = 'video-modal';
  dialog.setAttribute('aria-label', '映像');
  dialog.innerHTML =
    '<div class="video-modal__body">' +
    '  <div class="video-modal__frame"></div>' +
    '  <p class="video-modal__caption"><span class="video-modal__title"></span>' +
    '  <a class="video-modal__link" href="#">記事はこちら</a></p>' +
    '</div>' +
    '<button class="video-modal__close" type="button" aria-label="閉じる"></button>';
  document.body.appendChild(dialog);

  var frame = dialog.querySelector('.video-modal__frame');
  var title = dialog.querySelector('.video-modal__title');
  var link = dialog.querySelector('.video-modal__link');

  function open(button) {
    // ファイルを直接開いたとき（file://）は YouTube が埋め込みを断る（エラー153）ので、YouTube を新しいタブで開く
    if (location.protocol === 'file:') {
      window.open('https://www.youtube.com/watch?v=' + encodeURIComponent(button.dataset.yt), '_blank', 'noopener');
      return;
    }
    var iframe = document.createElement('iframe');
    iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(button.dataset.yt) + '?autoplay=1&rel=0';
    iframe.title = button.dataset.title || 'YouTube';
    iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    iframe.allowFullscreen = true;
    frame.replaceChildren(iframe);
    title.textContent = button.dataset.title || '';
    link.setAttribute('href', button.dataset.href || '#');
    link.hidden = !button.dataset.href; // YouTube だけの映像（記事なし）はリンクを出さない
    dialog.showModal();
    document.body.classList.add('is-modal-open');
  }

  function close() {
    if (dialog.open) dialog.close();
  }

  dialog.addEventListener('close', function () {
    frame.replaceChildren(); // 再生を止める
    document.body.classList.remove('is-modal-open');
  });

  dialog.querySelector('.video-modal__close').addEventListener('click', close);

  // 窓の外（背景）を押したら閉じる
  dialog.addEventListener('click', function (event) {
    if (event.target === dialog) close();
  });

  buttons.forEach(function (button) {
    button.addEventListener('click', function () { open(button); });
  });
})();
