(function($, Drupal) {

  'use strict';

  Drupal.behaviors.breadcrumbs = {
    attach: function(context, settings) {
      if ($('div').is('.block--type-breadcrumb-banner') === false) {
        $('.block-system-breadcrumb-block .breadcrumb li, .block-system-breadcrumb-block .breadcrumb a').css('color', '#000000');
        $('.block-system-breadcrumb-block').css('top', '0');
        $('.breadcrumb').css('margin', '0');
      }
    }
  };
})(jQuery, Drupal);
