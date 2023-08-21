/**
 * @file
 * Global utilities.
 *
 *
 */
(function($, Drupal) {

  'use strict';

  Drupal.behaviors.global = {
    attach: function(context, settings) {
      $('.checkout-pane-coupon-redemption .form-text').attr('placeholder', 'Have a coupon?');
      $('.block-system-breadcrumb-block').addClass('container');
      $('.block--type-image-link .field--name-field-item').addClass('view-content row');
      $('.block--type-image-link .field--name-field-item .field__item').addClass('col-md-3 views-row');

      var $searchToggle = $('.search-toggle');
      var $searchForm = $('.search form');

      $searchToggle.once('global').click(function () {
        $searchToggle.toggleClass('active');
        $searchForm.toggleClass('active');
      });

      $('#edit-search-api-fulltext').attr('minlength', 3);
      $('#edit-search-api-fulltext--2').attr('minlength', 3);

      // Add a click event listener to the document
      $(document).on('click', function (event) {
        // Check if the click target is not within the search form or toggle
        if (!$(event.target).closest('.search-toggle, .search form').length) {
          $searchToggle.removeClass('active');
          $searchForm.removeClass('active');
        }
      });
      
      if (screen.width < 992) {
        // Operations with classes
        $('.path-shop .fix-content').addClass('col-md-12');
        $('.page-node-type-article .container > div').removeClass('row');
        // Moving footer blocks
        var first = $('.footer-first-container');
        var third = $('.footer-third-container');
        first.before(third);
      }
      // Hiding Manage Existing button on newsletters block for anon users
      if ($('#edit-mail-0-value').length) {
        $('#edit-manage').hide();
      }

      // Product image hover
      $('.product-wrapper').hover(
        function () {
          $(this).find('h3.product-title').addClass('hover');
          $(this).find('.field--name-field-image').addClass('hide');
        },
        function () {
          $(this).find('h3.product-title').removeClass('hover');
          $(this).find('.field--name-field-image').removeClass('hide');
        }
      );

      // Product variations colors hide
      var products = $('.slick-slide .product-info-section .product--rendered-attribute .form-radios, .views-row .product-info-section .product--rendered-attribute .form-radios').once('global');
      products.each(function (key, product) {
        if ($(product).children().length > 5) {
          $(product).css('justify-content', 'left');

          var colors = $(product).children().length - 5;
          var more = '<a class="link-more">+' + colors + ' more</a>';
          $(product).after(more);
        }
        $('.link-more').click(
          function () {
            $(this).addClass('hidden');
            $(product).css('flex-wrap', 'wrap');
          }
        );
      });

      // Main menu additional classes

      $("a.menuparent:contains('Brand')").addClass("shop-by-brand-link").once('global');
    }
  };
})(jQuery, Drupal);
