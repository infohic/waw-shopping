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

      $('.search-toggle').click(function () {
        $('.search form').toggleClass('active');
      });

      // $('.delete-order-item').click(function( event ) {
      //   event.preventDefault();
      //   $('.delete-order-item').attr('data-toggle', 'modal').attr('data-target', '#exampleModal');
      //   $('.modal .btn-primary').click(function ( event ) {
      //     $('.delete-order-item').click();
      //   });
      // });

      if (screen.width < 992) {
        // Operations with classes
        $('.path-shop .fix-content').addClass('col-md-12');
        $('.page-node-type-article .container > div').removeClass('row');
      }
    }
  };
})(jQuery, Drupal);
