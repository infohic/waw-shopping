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
    }
  };
})(jQuery, Drupal);
