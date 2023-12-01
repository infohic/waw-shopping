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
        $('.categories-facet h2').once('shop').click(function () {
          $('.categories-facet .facets-widget-links').toggle();
          $('.categories-facet h2').toggleClass('closed');
        });
        $('.collections-facet h2').once('shop').click(function () {
          $('.collections-facet .facets-widget-links').toggle();
          $('.collections-facet h2').toggleClass('closed');
        });
        $('.price-facet h2').once('shop').click(function () {
          $('.price-facet .facets-widget-range_slider').toggle();
          $('.price-facet h2').toggleClass('closed');
        });
        $('.brand-facet h2').once('shop').click(function () {
          $('.brand-facet .facets-widget-dropdown').toggle();
          $('.brand-facet h2').toggleClass('closed');
        });
        $('.concern-facet h2').once('shop').click(function () {
          $('.concern-facet .facets-widget-dropdown').toggle();
          $('.concern-facet h2').toggleClass('closed');
        });
        $('.type-facet h2').once('shop').click(function () {
          $('.type-facet .facets-widget-dropdown').toggle();
          $('.type-facet h2').toggleClass('closed');
        });
        $('.color-facet h2').once('shop').click(function () {
          $('.color-facet .facets-widget-checkbox').toggle();
          $('.color-facet h2').toggleClass('closed');
        });

        $('.facet, .search-facet .form-search').attr('placeholder', 'Search');
      }
    }
  };
})(jQuery, Drupal);
