(function($, Drupal) {

  'use strict';

  Drupal.behaviors.shop = {
    attach: function(context, settings) {
      if (screen.width < 992) {
        // Filters for Shop page in mobile version
        $('.search-facet').hide();

        $('#block-filterby').once('shop').click(function () {
          $('#filterBreadcrumb').modal('show');
        });
        $('.categories-facet h2').once('shop').click(function () {
          $('.categories-facet h2').toggleClass('closed');
        });
        $('.collections-facet h2').once('shop').click(function () {
          $('.collections-facet h2').toggleClass('closed');
        });
        $('.price-facet h2').once('shop').click(function () {
          $('.price-facet h2').toggleClass('closed');
        });
        $('.brand-facet h2').once('shop').click(function () {
          $('.brand-facet h2').toggleClass('closed');
        });
        $('.concern-facet h2').once('shop').click(function () {
          $('.concern-facet h2').toggleClass('closed');
        });
        $('.type-facet h2').once('shop').click(function () {
          $('.type-facet h2').toggleClass('closed');
        });
        $('.color-facet h2').once('shop').click(function () {
          $('.color-facet h2').toggleClass('closed');
        });

        $('.facet, .search-facet .form-search').attr('placeholder', 'Search');
      }
    }
  };
})(jQuery, Drupal);
