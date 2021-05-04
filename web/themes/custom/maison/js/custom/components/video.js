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
        if (oldSrc.startsWith('https://www.youtube.com', 0)) {
          let isAutoPlay = oldSrc.match(/autoplay=([^&]*)/);
          if (isAutoPlay && isAutoPlay[1] == 0) {
            return oldSrc.replace('autoplay=0', 'autoplay=1&mute=1&loop=1&controls=0&modestbranding=0&showinfo=0');
          }
        }
        if (oldSrc.startsWith('https://player.vimeo.com', 0)) {
          let isAutoPlay = oldSrc.match(/autoplay=([^&]*)/);
          if (isAutoPlay && isAutoPlay[1] == 0) {
            return oldSrc.replace('autoplay=0', 'autoplay=1&api=1&byline=0&portrait=0&title=0&background=1&loop=1&muted=1');
          }
        }
      });
    }
  };
})(jQuery, Drupal);
