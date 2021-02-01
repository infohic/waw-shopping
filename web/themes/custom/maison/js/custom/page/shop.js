(function($, Drupal) {

  'use strict';

  Drupal.behaviors.shop = {
    attach: function(context, settings) {
      if (screen.width < 992) {
        // Filters for Shop page in mobile version
        $('.facet, .search-facet').hide();
        $('#block-filterby').click(function () {
          $('.facet, .search-facet').toggle();
        });

        $('.categories-facet').once('shop').click(function () {
          $('.categories-facet .facets-widget-links').toggle();
        });
        $('.price-facet').click(function () {
          $('.price-facet .facets-widget-range_slider').toggle();
        });
        $('.color-facet').click(function () {
          $('.color-facet .facets-widget-checkbox').toggle();
        });
        $('.size-facet').click(function () {
          $('.size-facet .facets-widget-checkbox').toggle();
        });

        $('.facet, .search-facet .form-search').attr('placeholder', 'Search');
      }
    }
  };
})(jQuery, Drupal);
