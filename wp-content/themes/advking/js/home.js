$(function () {
  $('.video-link .slider a').colorbox({
        iframe: true,
        innerWidth: 560,
        innerHeight: 315,
        scrolling: false,
   title: function(){
  var url = $(this).attr('data-article');
  var ttl = $(this).attr('title');
  return '<a href="' + url + '">'+ttl+' 記事はこちら'+'</a>';
   }
  });
 
$('.slide-area .slider').slick({
  dots: false,
  infinite: true,
  speed: 300,
  slidesToShow: 4,
  variableWidth: true
});
 
  function sliderSetting(){
 
 var width = $(window).outerWidth();

 if(width <= 1000){
     $('.home-area .slider').not('.slick-initialized').slick({

         draggable: true,
      infinite: true,
         dots: false,
         arrows: false,
  slidesToShow: 4,
      variableWidth: true
     });
 } else {
     $('.home-area .slider.slick-initialized').slick('unslick');
 }
}

sliderSetting();

$(window).resize( function() {
 sliderSetting();
});
});