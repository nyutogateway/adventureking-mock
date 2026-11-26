$(function () {
  $(".entry-header img, .panel-layout img").attr("data-aos", "zoom-out");
  $(".article_movie a").colorbox({
    iframe: true,
    innerWidth: 560,
    innerHeight: 315,
    scrolling: false
  });	
  $("#gallery-1 dt a").colorbox();
  $(".slide-area .slider").slick({
    dots: false,
    infinite: true,
    speed: 300,
    slidesToShow: 1,
    variableWidth: true
  });
  $(".slider_gallery .slider").slick({
    dots: false,
    infinite: true,
    speed: 300,
    slidesToShow: 1,
    asNavFor: ".slider_gallery .slider-nav"
  });
  $(".slider_gallery .slider-nav").slick({
    asNavFor: ".slider_gallery .slider",
    variableWidth: true,
    infinite: true,
    slidesToScroll: 1,
    slidesToShow: 6,
	focusOnSelect: true,
    arrows: false
  });
});