(function($, Drupal) {

  'use strict';

  Drupal.behaviors.product = {
    attach: function(context, settings) {
      $(".block-views-blockproduct-blocks-block-2 .row .views-row:not(:last-child)").once().after('<div class="plus"><p>+</p></div>');
    }
  };
})(jQuery, Drupal);
