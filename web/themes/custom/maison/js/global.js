/**
 * @file
 * Global utilities.
 *
 */
(function($, Drupal, once) {

  'use strict';

  Drupal.behaviors.global = {
    attach: function(context, settings) {
      // On AJAX start, show the loader
      $(document).ajaxStart(function () {
        $('.ajax-progress-throbber .throbber').html(`
          <div class="line"></div>
          <div class="line"></div>
          <div class="line"></div>
        `);
      });

      // On AJAX stop, remove the loader content
      $(document).ajaxStop(function () {
        $('.ajax-progress-throbber .throbber').empty();
      });
      $(function() {

        // Add 'use-ajax' class when the page is first loaded
        $('a[href="/shop?page=1"]').addClass('use-ajax');

        // Ensure the class is added if the pager is updated dynamically via AJAX
        $(document).ajaxComplete(function() {
          $('a[href="/shop?page=1"]').addClass('use-ajax');
        });
      });
      jQuery(document).ready(function() {

        let fields = [
          '.form-item-shipping-information-shipping-profile-address-0-address-given-name input',
          '.form-item-shipping-information-shipping-profile-address-0-address-family-name input',
          '.form-item-shipping-information-shipping-profile-address-0-address-address-line1 input',
          '.form-item-shipping-information-shipping-profile-address-0-address-locality input',
          '.form-item-shipping-information-shipping-profile-field-phone-0-value input',

          '.form-item-payment-information-billing-information-address-0-address-given-name input',
          '.form-item-payment-information-billing-information-address-0-address-locality input',
          '.form-item-payment-information-billing-information-address-0-address-address-line1 input',
          '.form-item-payment-information-add-payment-method-billing-information-field-phone-0-value input',
          '.form-item-payment-information-add-payment-method-billing-information-address-0-address-locality input',
          '.form-item-payment-information-add-payment-method-billing-information-address-0-address-given-name input',
          '.form-item-payment-information-add-payment-method-billing-information-address-0-address-address-line1 input'
        ];

        // Add form-required class to labels
        jQuery.each(fields, function (index, selector) {
          let field = jQuery(selector);
          let label = field.closest('.form-item').find('label');
          label.addClass('form-required');
        });
        if (window.location.href.includes('order_information')) {
          const style = document.createElement('style');
          style.textContent = `
							.path-checkout .messages.messages--error {
									display: none;
							}
					`;
          document.head.appendChild(style);
        }
        jQuery('.country').on('change', function () {
          let pageUrl = window.location.href;

          // Hide the error message if on "order_information" page
          if (pageUrl.includes("order_information")) {
            jQuery('.messages.messages--error').hide();
          }
        });
      });

      jQuery('input[type="submit"][value="Continue to review"]').click(function(event) {
        // Define fields to validate
        let fields = [
          // Shipping Information
          '.form-item-shipping-information-shipping-profile-address-0-address-given-name input',
          '.form-item-shipping-information-shipping-profile-address-0-address-family-name input',
          '.form-item-shipping-information-shipping-profile-address-0-address-address-line1 input',
          '.form-item-shipping-information-shipping-profile-address-0-address-locality input',
          '.form-item-shipping-information-shipping-profile-field-phone-0-value input',

          // Billing Information
          '.form-item-payment-information-billing-information-address-0-address-given-name input',
          '.form-item-payment-information-billing-information-address-0-address-locality input',
          '.form-item-payment-information-billing-information-address-0-address-address-line1 input',
          '.form-item-payment-information-add-payment-method-billing-information-field-phone-0-value input',
          '.form-item-payment-information-add-payment-method-billing-information-address-0-address-locality input',
          '.form-item-payment-information-add-payment-method-billing-information-address-0-address-given-name input',
          '.form-item-payment-information-add-payment-method-billing-information-address-0-address-address-line1 input'
        ];

        let formIsValid = true;

        // Validate each field
        jQuery.each(fields, function(index, selector) {
          let field = jQuery(selector);
          let label = field.closest('.form-item').find('label');

          // Check if field is visible and empty
          if (field.is(':visible') && field.val().trim() === '') {
            formIsValid = false;
            field.addClass('required error').attr('aria-invalid', 'true');
            label.addClass('form-required');
          } else if (field.is(':visible') && field.val().trim() !== '') {
            field.removeClass('required error').attr('aria-invalid', 'false');
            label.removeClass('form-required');
          }
        });

        // Prevent form submission if validation fails
        if (!formIsValid) {
          event.preventDefault();
        }
      });

      jQuery('input[type="text"], input[type="email"], input[type="tel"], textarea').on('input', function() {
        let field = jQuery(this);
        let label = field.closest('.form-item').find('label');

        // If the field is not empty, remove the required class
        if (field.val().trim() !== '') {
          field.removeClass('required error').attr('aria-invalid', 'false');
          label.removeClass('form-required');
        } else {
          field.addClass('required error').attr('aria-invalid', 'true');
          label.addClass('form-required');
        }
      });

      document.addEventListener('DOMContentLoaded', function() {
        let video = document.querySelector('video[autoplay]');
        if (video) {
          video.addEventListener('ended', function() {
            this.currentTime = 0;
            this.play();
          });

          if (video.paused) {
            video.play();
          }
        }
      });

      $('.checkout-pane-coupon-redemption .form-text').attr('placeholder', 'Have a coupon?');
      $('.block--type-image-link .field--name-field-item').addClass('view-content row');
      $('.block--type-image-link .field--name-field-item .field__item').addClass('col-md-3 views-row');
      $('.views-row').css('padding-top', '15px');

      var $searchToggle = $(once('global', '.search-toggle'));
      var $searchForm = $('.search form');

      $searchToggle.click(function (event) {
        $searchToggle.toggleClass('active');
        $searchForm.toggleClass('active');
        event.stopPropagation(); // Prevent the event from bubbling up to the document
      });

      $(document).click(function (event) {
        if (!$(event.target).closest('.search-toggle, .search form').length) {
          $searchToggle.removeClass('active');
          $searchForm.removeClass('active');
        }
      });

      $('#edit-search-api-fulltext').attr('minlength', 3);
      $('#edit-search-api-fulltext--2').attr('minlength', 3);

      var documentOnce = once('global', document);
      documentOnce.forEach(function (element) {
        $(element).click(function (event) {
          if (!$(event.target).closest('.search-toggle, .search .form-text, .search-api-autocomplete-search').length) {
            $searchToggle.removeClass('active');
            $searchForm.removeClass('active');
          }
        });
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

      // Animation for arrows in mobile view in Four pillars section
      $('.paragraph--type--four-pillars-item').hover(
        function () {
          $(this).find('.field--name-field-title').addClass('open');
        },
        function () {
          $(this).find('.field--name-field-title').removeClass('open');
        }
      );

      // Added open class to mobile-filter for changing styles when it open
      $('.mobile-filters').on('click', function() {
        $('.mobile-filters').each(function() {
          $(this).removeClass('open');
        });
        $(this).addClass('open');
      });

      // Open cart on click
      $(document).on('click', '.block-commerce-cart', function() {
        $(this).addClass('open');
        $('body').addClass('no-scroll cart-open');
        $('.overlay-cart').show();
        $('.cart-block--contents').css('transform', 'translateX(0)');
        $('.close-button').removeClass('hidden');
        if ($('.cart-block--contents').length <= 0) {
          $('.overlay-cart').hide();
          $('body').removeClass('no-scroll cart-open');
        }
      });

      // Close cart on overlay click
      $(document).on('click', '.overlay-cart', function() {
        $('.block-commerce-cart').removeClass('open');
        $('body').removeClass('no-scroll cart-open');
        $(this).hide();
        $('.cart-block--contents').css('transform', 'translateX(100%)');
        $('.close-button').addClass('hidden');
      });

      // Close cart on close button click
      $(document).on('click', '.close-button', function(event) {
        event.stopPropagation();
        $('.block-commerce-cart').removeClass('open');
        $('body').removeClass('no-scroll cart-open');
        $('.overlay-cart').hide();
        $('.cart-block--contents').css('transform', 'translateX(100%)');
        $('.close-button').addClass('hidden');
      });

      //Don't display empty facets
      var mobileFilters = document.querySelectorAll('#filterBreadcrumb .mobile-filters');
      mobileFilters.forEach(function (filter) {
        var facetsLinks = filter.querySelector('.facet-empty');
        if (facetsLinks) {
          filter.style.display = 'none';
        }
      });

      // Product variations colors hide
      var products = once('global', '.slick-slide .product-info-section .product--rendered-attribute .form-radios, .views-row .product-info-section .product--rendered-attribute .form-radios');
      products.forEach(function (product) {
        if ($(product).children().length > 5) {
          $(product).css('justify-content', 'left');

          var colors = $(product).children().length - 5;
          var more = '<a class="link-more">+' + colors + ' more</a>';
          $(product).after(more);
        }
        once('global', '.link-more').forEach(function (element) {
          $(element).click(function () {
            $(this).addClass('hidden');
            $(product).css('flex-wrap', 'wrap');
          });
        });
      });

      // Main menu additional classes
      once('global', $("a.menuparent:contains('Brand')")).forEach(function (element) {
        $(element).addClass("shop-by-brand-link");
      });

      // Fixed Menu in top
      let lastScrollTop = 0;
      const header = document.querySelector('.top-header');
      const pageContainer = document.querySelector('.page-container');

      window.addEventListener('scroll', function() {
        let scrollTop = window.pageYOffset || document.documentElement.scrollTop;

        if (scrollTop > lastScrollTop && scrollTop > 10 ) {
          // Scroll down
          header.style.transform = 'translateY(-100%)';
        } else {
          // Scroll up
          header.style.transform = 'translateY(0)';
        }
        lastScrollTop = scrollTop;
        if (scrollTop === 0) {
          header.style.transform = 'translateY(0)';
        }
        // Check if cart is open
        if ($('body').hasClass('cart-open')) {
          header.style.transform = 'translateY(0)';
        }
      });

      let contentRegion = $('#block-maison-content');
      if (contentRegion.find('#search404-page-text').length) {
        contentRegion.addClass('container');
      }

      //modify mobile look of my cart before checkout
      if (window.innerWidth <= 576) {
        var totalPriceElement = $("td.views-field-total-price__number");

        if (totalPriceElement.length && !totalPriceElement.find('span.price-text').length) {
          totalPriceElement.prepend('<span class="price-text" style="font-size: 16px; padding-right: 15px;">Price: </span>');
        }
      }

      //Added functionality to open chat-button
      const chatButton = once('chat-button', document.querySelector(".chat-button"));
      if (chatButton.length > 0) {
        chatButton[0].addEventListener("click", function() {
          window.open("https://wa.me/96170416736", "_blank");
        });
      }

      //Remove Cart block if we're on Cart page
      if ($('.path-cart').length > 0) {
        $('.block-commerce-cart').remove();
      }

      //Replace Remove button in Cart form
      $('.view-commerce-cart-form tr').each(function() {
        let removeButton = $(this).find('.views-field-remove-button');

        if (removeButton.length > 0) {
          let variationCart = $(this).find('.variation-cart .field--name-field-image');
          if (variationCart.length > 0) {
            $('.view-commerce-cart-form thead .views-field-remove-button').remove();
            variationCart.append(removeButton);
          }
        }
      });

      //hide postal code is country is lebanon
      const postalCodeInput = jQuery('.form-item-shipping-information-shipping-profile-address-0-address-postal-code');
      const postalPay = jQuery('.form-item-payment-information-billing-information-address-0-address-postal-code');
      var postalCodePayInput = jQuery('.form-item-payment-information-add-payment-method-billing-information-address-0-address-postal-code');

      jQuery('.country option:selected').each(function() {
        var optionValue = jQuery(this).val();
        if (optionValue === 'LB') {
          postalCodeInput.hide();
          postalPay.hide();
          if (postalCodePayInput.length > 0) {
            postalCodePayInput.closest('.js-form-item').hide();
          }
        } else {
          postalCodeInput.show();
          postalPay.show();
          if (postalCodePayInput.length > 0) {
            postalCodePayInput.closest('.js-form-item').show();
          }
        }
      });
      // Listen for changes
      jQuery('.country').on('change', function() {
        jQuery('.country option:selected').each(function() {
          var optionValue = jQuery(this).val();
          if (optionValue === 'LB') {
            postalCodeInput.hide();
            postalPay.hide();
            if (postalCodePayInput.length > 0) {
              postalCodePayInput.closest('.js-form-item').hide();
            }
          } else {
            postalCodeInput.show();
            postalPay.show();
            if (postalCodePayInput.length > 0) {
              postalCodePayInput.closest('.js-form-item').show();
            }
          }
        });
      });
    }
  };
})(jQuery, Drupal, once);

