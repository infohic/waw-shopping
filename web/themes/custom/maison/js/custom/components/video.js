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

      $('.slick-slide .field--name-field-video iframe').attr('src', function(i, oldSrc) {
        var isAutoPlay = oldSrc.match(/autoplay=([^&]*)/);
        if (isAutoPlay && isAutoPlay[1] == 0) {
          return oldSrc.replace('autoplay=0', 'autoplay=1&mute=1');
        }
      });
    }
  };
})(jQuery, Drupal);
