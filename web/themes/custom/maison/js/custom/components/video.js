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

      // if ($(elem).closest('.parent').addClass('active_list')) {
      //
      // }
      // console.log($('.field--name-field-video iframe').closest('.slick-slide'));
    }
  };
})(jQuery, Drupal);
