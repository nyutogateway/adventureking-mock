$(function () {
  $(".navbar_toggle").on("click", function () {
    $("html").toggleClass("open");
  });

  $(".menu-item-has-children > a").addClass('with-sub');
  $(".with-sub").on("mouseenter", function () {
    $(".with-sub").removeClass("on").next().removeClass("on");
    $(this).addClass("on").next().addClass("on");
  });
  //objedt-fit（IE対策）
  objectFitImages();

  setTimeout(function () {
    //AOS
    AOS.init({
      easing: "ease-in-out-sine",
      once: true,
    });
  }, 100);

  // pageTopボタンの表示可否
  var topBtn = $("#pageTop");
  topBtn.hide();
  $(window).scroll(function () {
    if ($(this).scrollTop() > 80) {
      //---- 画面を80pxスクロールしたら、ボタンを表示する
      topBtn.fadeIn();
    } else {
      //---- 画面が80pxより上なら、ボタンを表示しない
      topBtn.fadeOut();
    }

    // フッターまで行ったら高さを調整
    var scrollHeight = $(document).height(); // ドキュメントの高さ
    var scrollPosition = $(window).height() + $(window).scrollTop(); // スクロール中のウインドウ下部の位置
    var footHeight = $("#site-footer").innerHeight()+50; // フッターの高さ
    if (scrollHeight - scrollPosition <= footHeight) {
      // ウインドウの下部の位置が、フッターの高さの位置にはいったら"#pageTop"のpositionをabsoluteに変更し、フッターの高さの位置にする
      $("#pageTop").css({
        position: "absolute",
        bottom: footHeight,
      });
    } else {
      // それ以外の場合は元のcssスタイルを指定
      $("#pageTop").css({
        position: "fixed",
        bottom: "0px",
      });
    }
  });

  // ボタンをクリックしたら、スクロールして上に戻る
  topBtn.click(function () {
    $('body,html').animate({
      scrollTop: 0
    }, 500);
    return false;
  });

  $(window).on("load resize", function () {
    var winW = $(window).width();
    var devW = 780;
    if (winW <= devW) {
      $("body").addClass("sp-wide");
      //var height = $(".sp-wide #site-header").height();
      //$("body").css("margin-top", height);
    } else {
      $("body").removeClass("sp-wide");
      //$("body").css("margin-top", "0");
      //ヘッダーの高さ分だけコンテンツを下げる
      //var height = $(".post-b #site-header,.post-c #site-header,.archives #site-header").height();
      //$(".post-b,.post-c,.archives").css("margin-top", height);
    }
  });
});
/* ===== モック確認用：右下に A案・B案 への切り替えバーを出す（_mock/shared/js/current-bar.js）。本番には入れない ===== */
(function () {
  var me = document.currentScript;
  if (!me) return;
  var s = document.createElement('script');
  s.src = new URL('../../../../_mock/shared/js/current-bar.js', me.src).href;
  (document.body || document.head).appendChild(s);
})();
