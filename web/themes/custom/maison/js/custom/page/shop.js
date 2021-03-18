(function($, Drupal) {

  'use strict';

  Drupal.behaviors.shop = {
    attach: function(context, settings) {
      if (screen.width < 992) {
        // Filters for Shop page in mobile version
        $('.facet, .search-facet').hide();
        $('#block-filterby').once('shop').click(function () {
          $('#block-filterby h2').toggleClass('arr-top');
          $('.facet, .search-facet').toggle();
        });

        $('.categories-facet').once('shop').click(function () {
          $('.categories-facet .facets-widget-links').toggle();
          $('.categories-facet h2').toggleClass('closed');
        });
        $('.price-facet').once('shop').click(function () {
          $('.price-facet .facets-widget-range_slider').toggle();
          $('.price-facet h2').toggleClass('closed');
        });
        $('.color-facet').once('shop').click(function () {
          $('.color-facet .facets-widget-checkbox').toggle();
          $('.color-facet h2').toggleClass('closed');
        });
        $('.size-facet').once('shop').click(function () {
          $('.size-facet .facets-widget-checkbox').toggle();
          $('.size-facet h2').toggleClass('closed');
        });

        $('.facet, .search-facet .form-search').attr('placeholder', 'Search');
      }
    }
  };
})(jQuery, Drupal);
