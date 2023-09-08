(function($, Drupal) {

  'use strict';

  Drupal.behaviors.breadcrumbs = {
    attach: function(context, settings) {
        $('.block-system-breadcrumb-block').removeClass('container');
        $('.block-system-breadcrumb-block .breadcrumb').addClass('container');
    }
  };
})(jQuery, Drupal);
