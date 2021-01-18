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

      // Price sale
      let default_price = $('.products .default-price');
      let sale_price = $('.products .promotion-price .field--name-price');
      for(let i = 0; i < default_price.length; i++){
        if (default_price.get([i]).innerHTML === sale_price.get([i]).innerHTML) {
          $('.products .promotion-price .field--name-price').hide();
        }
        if (default_price.get([i]).innerHTML !== sale_price.get([i]).innerHTML)  {
          $($('.products .promotion-price .field--name-price').get([i])).show().css('background', '#ff4747');
        }
      }

      let full_default_price = $('.product-full .views-field-price__number .field-content');
      let full_sale_price = $('.product-full .views-field-price__number-1 .field-content');
      for(let i = 0; i < full_default_price.length; i++){
        if (full_default_price.get([i]).innerHTML === full_sale_price.get([i]).innerHTML) {
          $('.product-full .views-field-price__number-1 .field-content').hide();
        }
        if (full_default_price.get([i]).innerHTML !== full_sale_price.get([i]).innerHTML)  {
          $($('.product-full .views-field-price__number-1 .field-content').get([i])).show().css('background', '#ff4747');
        }
      }

      // Added attributes
      $('.checkout-pane-coupon-redemption .form-text').attr('placeholder', 'Have a coupon?');
      $('.products .view-content > .views-row > div > .field--name-price').addClass('default-price');

      // Mobile functionality
      if (screen.width < 992) {
        // Filters for Shop page in mobile version
        $('.facet, .search-facet').hide();
        $('#block-filterby').click(function() {
          $('.facet, .search-facet').toggle();
        });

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

        $('.facet, .search-facet .form-search').attr('placeholder', 'Search');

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
