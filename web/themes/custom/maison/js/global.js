/**
 * @file
 * Global utilities.
 *
 */
(function ($, Drupal, once) {

  'use strict';

  Drupal.behaviors.global = {
    attach: function (context, settings) {
      $(function () {

        // Add 'use-ajax' class when the page is first loaded
        $('a[href="/shop?page=1"]').addClass('use-ajax');

        // Ensure the class is added if the pager is updated dynamically via AJAX
        $(document).ajaxComplete(function () {
          $('a[href="/shop?page=1"]').addClass('use-ajax');
        });
      });
      jQuery(document).ready(function () {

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

      jQuery('input[type="submit"][value="Continue to review"]').click(function (event) {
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
        jQuery.each(fields, function (index, selector) {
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

      jQuery('input[type="text"], input[type="email"], input[type="tel"], textarea').on('input', function () {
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

      document.addEventListener('DOMContentLoaded', function () {
        let video = document.querySelector('video[autoplay]');
        if (video) {
          video.addEventListener('ended', function () {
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

      //Express-checkout
      if (window.location.pathname.includes('/checkout/') && window.location.pathname.includes('/login')) {
        setTimeout(() => {
          const guestButton = document.querySelector('input[name="op"][value="Continue as Guest"]');
          if (guestButton) {
            guestButton.click();
          }
        }, 0); // Try to click the button as soon as possible
      }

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

      //Close filter-breadcrumb modal window
      jQuery(document).on('click', '.filter-breadcrumb .close', function () {
        $('html').css('overflow', 'auto');
      });
      // Added open class to mobile-filter for changing styles when it open
      $('.mobile-filters').on('click', function () {
        $('.mobile-filters').each(function () {
          $(this).removeClass('open');
        });
        $(this).addClass('open');
        $('html').css('overflow', 'hidden');
      });

      // Function to toggle 'open' class for the current facet and close others
      function toggleFacet(facetClass) {
        $(document).find('.facet').removeClass('open');
        let selector = `[data-drupal-facet-id="${facetClass}"]`;
        $(document).find(selector).closest('.facet').addClass('open');
      }

      // Handle the change event for mobile facets
      if (window.innerWidth <= 768) {
        jQuery(document).on('click', '.facet-item', function () {
          let facetActive = $(this).closest('ul').attr('data-drupal-facet-id');
          jQuery(document).ajaxComplete(function () {
            toggleFacet(facetActive);
          });
        });
      }

      //buttons functionality for mobile filters
      function createFacetButtons() {
        // Re-bind the apply button click functionality after appending
        $('.facet-apply-button').on('click', function () {
          $('#filterBreadcrumb').modal('hide');
          $('html').css('overflow', 'auto');
        });
      }

      //Add custom throbber to Sort in shop while ajax works
      var throbber;
      $(document).on('change', '.sort-in-shop .form-select', function () {
        var sortInShop = $(this);
        var existingDrupalThrobber = $('.ajax-progress.ajax-progress-fullscreen');
        if (existingDrupalThrobber.length) {
          existingDrupalThrobber.remove();
        }
        if (!throbber || !throbber.length) {
          throbber = $('<div class="ajax-progress ajax-progress-fullscreen"><div class="ajax-throbber sk-wave">\n' +
            '              <div class="sk-wave-rect"></div>\n' +
            '              <div class="sk-wave-rect"></div>\n' +
            '              <div class="sk-wave-rect"></div>\n' +
            '              <div class="sk-wave-rect"></div>\n' +
            '            </div></div>');
          sortInShop.after(throbber);
        }

        $(document).one('ajaxComplete', function () {
          if (throbber && throbber.length) {
            throbber.remove();
            throbber = null;
          }
        });
      });

      // Call the function on page load
      $(document).ready(function () {
        createFacetButtons();

        // Re-run the function on window resize
        $(window).resize(function () {
          createFacetButtons();
        });
      });

      // Open cart on click
      $(document).on('click', '.block-commerce-cart', function () {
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
      $(document).on('click', '.overlay-cart', function () {
        $('.block-commerce-cart').removeClass('open');
        $('body').removeClass('no-scroll cart-open');
        $(this).hide();
        $('.cart-block--contents').css('transform', 'translateX(100%)');
        $('.close-button').addClass('hidden');
      });

      // Close cart on close button click
      $(document).on('click', '.close-button', function (event) {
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
      $(document).ready(function () {
        let lastScrollTop = 0;
        let isHeaderFixed = false;
        const header = $('.top-header');
        const breadcrumbs = $('.breadcrumbs');
        const headerParent = header.parent();
        const breadcrumbsParent = breadcrumbs.parent();
        const headerTopHeight = header.outerHeight();
        const headerHeight = $('.header').outerHeight();
        const breadcrumbsHeight = breadcrumbs.outerHeight();
        const toollbarPadding = $('body').css('padding-top');

        headerParent.css('position', 'relative');

        function checkScrollPosition() {
          let scrollTop = $(window).scrollTop();

          if (scrollTop > 0 && !isHeaderFixed) {
            isHeaderFixed = true;
            headerParent.css('height', headerTopHeight);
            header.addClass('top-header-fixed');
            setTimeout(() => {
              header.css('padding-top', toollbarPadding);
            }, 10);
          }
          if (scrollTop === 0 && isHeaderFixed) {
            isHeaderFixed = false;
            header.removeClass('top-header-fixed top-header-scroll');
            header.css('padding-top', 0);
            headerParent.css('height', 'auto');
          }

          //Fixed Breadcrumb to top
          if (scrollTop > (headerHeight)) {
            breadcrumbsParent.css('height', breadcrumbsHeight);
            breadcrumbs.addClass('breadcrumbs-fixed');
            breadcrumbs.css('top', headerTopHeight);
            setTimeout(() => {
              breadcrumbs.css('padding-top', toollbarPadding);
            }, 10);
          }
          if (scrollTop <= (headerHeight)) {
            breadcrumbs.removeClass('breadcrumbs-fixed');
            breadcrumbs.removeClass('breadcrumbs-scroll');
            breadcrumbs.css('padding-top', 0);
          }

          lastScrollTop = scrollTop;
        }

        $(window).on('scroll', checkScrollPosition);
        checkScrollPosition();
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
        chatButton[0].addEventListener("click", function () {
          window.open("https://wa.me/96170416736", "_blank");
        });
      }

      //Remove Cart block if we're on Cart page
      if ($('.path-cart').length > 0) {
        $('.block-commerce-cart').remove();
      }

      //Replace Remove button in Cart form
      $('.view-commerce-cart-form tr').each(function () {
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

      jQuery('.country option:selected').each(function () {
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
      jQuery('.country').on('change', function () {
        jQuery('.country option:selected').each(function () {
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

      // New search box functionality added below:
      const $facetsWidgetSearchbox = $('.facets-widget-searchbox', context);

      $facetsWidgetSearchbox.on("keyup", function () {
        let $input = $(this);
        let $context = $input.parent();
        let $facetsWidgetSearchboxNoResult = $context.find('.facets-widget-searchbox-no-result');
        let $targetList = $context.find('.facets-widget-searchbox-list');
        let targetListId = $targetList.attr('data-drupal-facet-id');
        let $facetsSoftLimitLink = $context.find('.facets-soft-limit-link');
        let filter = $input.val().toUpperCase();
        let displayCount = 0;
        let display = getDisplayBehavior.call(this);

        $("[data-drupal-facet-id='" + targetListId + "'] li").each(function () {
          if (filter !== '') {
            search.call(this, filter, display, $targetList, $context);
          } else {
            displayCount = resetSearch.call(this, $facetsSoftLimitLink, display, displayCount);
          }
        });

        handleNoResults(targetListId, $facetsWidgetSearchboxNoResult);
      });

      function search(filter, display, $targetList, $context) {
        let value = $(this).find('.facet-item__value').html();

        if (value.toUpperCase().indexOf(filter) !== -1) {
          if (!$(this).hasClass('hide-if-no-result')) {
            $(this).css('display', display);
          }
          $context.find('.facets-soft-limit-link').css('display', 'inline');
        } else {
          if (!$(this).hasClass('facet-item--expanded')) {
            $(this).css('display', 'none');
          } else {
            $(this).addClass('hide-if-no-result');
          }

          $context.find('.facets-soft-limit-link').css('display', 'none');
        }
      }

      function resetSearch($facetsSoftLimitLink, display, displayCount) {
        if ($facetsSoftLimitLink.length === 0 || $facetsSoftLimitLink.hasClass('open')) {
          if (!$(this).hasClass('hide-if-no-result')) {
            $(this).css('display', display);
          }
        } else {
          if (displayCount >= 5) {
            if (!$(this).hasClass('facet-item--expanded')) {
              $(this).css('display', 'none');
            } else {
              $(this).addClass('hide-if-no-result');
            }
          } else {
            if (!$(this).hasClass('hide-if-no-result')) {
              $(this).css('display', display);
            }
            displayCount += 1;
          }
        }
        $facetsSoftLimitLink.css('display', 'inline');

        return displayCount;
      }

      function getDisplayBehavior() {
        switch ($(this).attr('data-type')) {
          case 'checkbox':
            return 'flex';

          case 'links':
            return 'inline';
        }
      }

      function handleNoResults(targetListId, $facetsWidgetSearchboxNoResult) {
        if ($("[data-drupal-facet-id='" + targetListId + "'] li:visible:not(.hide-if-no-result)").length === 0) {
          $facetsWidgetSearchboxNoResult.removeClass('hide');
          $('.hide-if-no-result').addClass('hide');
        } else {
          $facetsWidgetSearchboxNoResult.addClass('hide');
          $('.hide-if-no-result').removeClass('hide');
        }
      }

      jQuery('#edit-submit-shop--2').off(); // Remove all events from the submit button
      // When the search form is submitted
      $('.search-bar').submit(function (e) {
        // Get the value of the search input field
        var searchQuery = $('#edit-search-api-fulltext, #edit-search-api-fulltext--2').val().trim();

        if (searchQuery) {
          var currentUrl = window.location.href;

          // Check if the search_api_fulltext query param already exists
          if (currentUrl.indexOf('search_api_fulltext') === -1) {
            // If the query parameter is not present, add it to the URL
            var newUrl = new URL(currentUrl);
            newUrl.searchParams.set('search_api_fulltext', searchQuery);
            window.history.pushState({path: newUrl.href}, '', newUrl.href);
          }
        }
      });
    }
  };
})(jQuery, Drupal, once);

