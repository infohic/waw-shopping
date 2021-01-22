(function($, Drupal) {

  'use strict';

  Drupal.behaviors.breadcrumbs = {
    attach: function(context, settings) {
      if ($('div').is('.block--type-breadcrumb-banner') === true) {
        $('.block-system-breadcrumb-block .breadcrumb').addClass('breadcrumb-img');
      } else {
        $('.block-system-breadcrumb-block').removeClass('container').css('background-color', '#e9ecef');
        $('.block-system-breadcrumb-block .breadcrumb').addClass('container');
      }
    }
  };
})(jQuery, Drupal);
