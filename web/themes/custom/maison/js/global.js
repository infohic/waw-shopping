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

      $('.search-toggle').once('global').click(function () {
        $('.search-toggle').toggleClass('active');
        $('.search form').toggleClass('active');
      });
      $('#edit-search-api-fulltext').attr('minlength', 3);
      $('#edit-search-api-fulltext--2').attr('minlength', 3);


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
        },
        function () {
          $(this).find('h3.product-title').removeClass('hover');
        }
      );
    }
  };
})(jQuery, Drupal);
