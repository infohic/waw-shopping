(function($, Drupal) {

  'use strict';

  Drupal.behaviors.components = {
    attach: function(context, settings) {
      if ($('.views-field-field-image-3 img').length ==0) {
        $('.views-field-field-image-3').css('display', 'none');
      }
    }
  };
})(jQuery, Drupal);
