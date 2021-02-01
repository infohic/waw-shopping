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

      $('.search-toggle').once('global').click(function () {
        $('.search form').toggleClass('active');
      });

      $('.path-cart .delete-order-item').removeAttr('type', 'submit').click(rem_click);
      function rem_click() {
        let id_button = this.id;
          $('#' + id_button).attr('data-toggle', 'modal').attr('data-target', '#exampleModal');
          $('.modal .btn-yes').click(function () {
            // $('#' + id_button).attr('type', 'submit').click();
            console.log("kjuhgukshg");
            console.log(id_button);
          });
      }

      if (screen.width < 992) {
        // Operations with classes
        $('.path-shop .fix-content').addClass('col-md-12');
        $('.page-node-type-article .container > div').removeClass('row');
      }
    }
  };
})(jQuery, Drupal);
