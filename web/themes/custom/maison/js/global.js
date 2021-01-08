/**
 * @file
 * Global utilities.
 *
 */
(function($, Drupal) {

  'use strict';

  Drupal.behaviors.global = {
    attach: function(context, settings) {
      if ($('.region-header').hasClass('center-header')) {
        $('.region-header .logo-img').addClass('col-md-12');
        $('.region-header .menu--main').addClass('col-md-7');
      }
      if ($('.region-header').hasClass('left-header')) {
        $('.region-header .logo-img').addClass('col-md-4');
        $('.region-header .menu--main').addClass('col-md-4');
        $('.region-header .menu--account').addClass('col-md-4');
      }
      $('.search-toggle').click(function () {
        $('.search form').toggleClass('active');
      });

      if (screen.width < 992) {
        $('.footer-first-container').addClass('col-md-12');

        const burgerIcon = $(".burger-icon");
        burgerIcon.click(function(e){
          $(this).toggleClass('open');
          $('.menu--main').toggleClass('open');
        });
      }

      let checkoutSubmit = $(context).find('[data-drupal-selector="edit-checkout"]');
      checkoutSubmit.clone().appendTo( $('.view-commerce-cart-form .field--name-total-price') );

      $('.plus').once('global').on('click', function () {
        let input = $(this).parent().find('.form-number');
        input.val(parseInt(input.val()) + 1);
      });
      $('.minus').once('global').on('click', function () {
        let input = $(this).parent().find(".form-number");
        input.val(parseInt(input.val()) - 1);
        if (input.val() == 0) {
          input.val(1);
        }
      });

      $('.checkout-pane-coupon-redemption .form-text').attr('placeholder', 'Have a coupon?');

    }
  };
})(jQuery, Drupal);
