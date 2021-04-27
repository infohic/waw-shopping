(function($, Drupal) {

  'use strict';

  Drupal.behaviors.video = {
    attach: function(context, settings) {
      $('.slider .slick-dots button').click(function (){
        $(".slider iframe").each(function() {
          var src= $(this).attr('src');
          $(this).attr('src',src);
        });
      });

      // let iframeSrc = $('.field--name-field-video iframe').attr('src');
      // let offAutoplay = /autoplay=0/gi;
      // let onAutoplay = iframeSrc.replace(offAutoplay, 'autoplay=1');
      // $('.slick-active .field--name-field-video iframe').attr('src', onAutoplay);

      // let videoStatus = document.querySelector(".slick-slide .field--name-field-video iframe").classList.contains("slick-active")
      // if (videoStatus) {
      //   $('.slick-active .field--name-field-video iframe').attr('src', onAutoplay);
      // } else {
      //   console.log('lll');
      // }
    }
  };
})(jQuery, Drupal);
