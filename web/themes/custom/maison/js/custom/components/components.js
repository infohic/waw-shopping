(function($, Drupal) {

  'use strict';

  Drupal.behaviors.components = {
    attach: function(context, settings) {
      if ($('.views-field-field-image-3 img').length ==0) {
        $('.views-field-field-image-3').css('display', 'none');
      }

      if (window.innerWidth <= 992) {
        let checkCollection = $('.view-collections .slick-slide');

        for (let i = 0; i <= checkCollection.length - 1; i++) {
          if (checkCollection[i].innerHTML.indexOf('img') == -1) {
            checkCollection[i].hidden = true;
          }
        }
      }
    }
  };
})(jQuery, Drupal);
