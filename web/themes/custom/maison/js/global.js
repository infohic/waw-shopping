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

      // Added plus and minus button for number input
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

      // Added attributes
      $('.checkout-pane-coupon-redemption .form-text').attr('placeholder', 'Have a coupon?');

      // Mobile functionality
      if (screen.width < 992) {
        // Filters for Shop page in mobile version
        $('.facet, .search-facet').hide();
        $('#block-filterby').click(function() {
          $('.facet, .search-facet').toggle();
        });

        $('.categories-facet .facets-widget-links, .price-facet .facets-widget-range_slider, .color-facet .facets-widget-checkbox, .size-facet .facets-widget-checkbox').hide();
        $('.categories-facet').click(function() {
          $('.categories-facet .facets-widget-links').toggle();
        });
        $('.price-facet').click(function() {
          $('.price-facet .facets-widget-range_slider').toggle();
        });
        $('.color-facet').click(function() {
          $('.color-facet .facets-widget-checkbox').toggle();
        });
        $('.size-facet').click(function() {
          $('.size-facet .facets-widget-checkbox').toggle();
        });

        // Burger menu
        const burgerIcon = $(".burger-icon");
        burgerIcon.click(function(e){
          $(this).toggleClass('open');
          $('.menu--main').toggleClass('open');
        });

        // Operations with classes
        $('.path-shop .fix-content').addClass('col-md-12');
        $('.page-node-type-article .container > div').removeClass('row');
      }
    }
  };
})(jQuery, Drupal);
