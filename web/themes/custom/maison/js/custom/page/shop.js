(function($, Drupal, once) {

  'use strict';

  Drupal.behaviors.shop = {
    attach: function(context, settings) {

      $(once('shop', '.brand-facet h2', context)).click(function () {
        $('.brand-facet').toggleClass('open');
      });
      $(once('shop', '.type-facet h2', context)).click(function () {
        $('.type-facet').toggleClass('open');
      });
      $(once('shop', '.concern-facet h2', context)).click(function () {
        $('.concern-facet').toggleClass('open');
      });
      $(once('shop', '.color-facet h2', context)).click(function () {
        $('.color-facet').toggleClass('open');
      });
      $(once('shop', '.capacity-facet h2', context)).click(function () {
        $('.capacity-facet').toggleClass('open');
      });

      if (screen.width < 992) {
        // Filters for Shop page in mobile version
        $('.search-facet').hide();

        $(once('shop', '#block-filterby', context)).click(function () {
          $('#filterBreadcrumb').modal('show');
        });
        $(once('shop', '.categories-facet h2', context)).click(function () {
          $('.categories-facet h2').toggleClass('closed');
        });
        $(once('shop', '.collections-facet h2', context)).click(function () {
          $('.collections-facet h2').toggleClass('closed');
        });
        $(once('shop', '.price-facet h2', context)).click(function () {
          $('.price-facet h2').toggleClass('closed');
        });
        $(once('shop', '.brand-facet h2', context)).click(function () {
          $('.brand-facet h2').toggleClass('closed');
        });
        $(once('shop', '.concern-facet h2', context)).click(function () {
          $('.concern-facet h2').toggleClass('closed');
        });
        $(once('shop', '.type-facet h2', context)).click(function () {
          $('.type-facet h2').toggleClass('closed');
        });
        $(once('shop', '.color-facet h2', context)).click(function () {
          $('.color-facet h2').toggleClass('closed');
        });
        $(once('shop', '.onsale-facet h2', context)).click(function () {
          $('.onsale-facet h2').toggleClass('closed');
        });

        $('.facet, .search-facet .form-search').attr('placeholder', 'Search');
      }
    }
  };
})(jQuery, Drupal, once);
