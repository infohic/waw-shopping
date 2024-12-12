(function($, Drupal, once) {
  'use strict';

  Drupal.behaviors.product = {
    attach: function(context, settings) {
      $(once('productBehavior', '.add-to-cart-link', context)).each(function() {
        $(this).on('click', function(e) {
          e.preventDefault();

          var productId = $(this).data('product');
          var variationId = $(this).data('variation');
          var $button = $(this);

          // Show throbber while processing AJAX request.
          var throbber = $('<div class="ajax-progress ajax-progress-throbber add-to-cart-ajax"><div class="throbber">&nbsp;</div></div>');
          $button.after(throbber);

          // Handle the add-to-cart action via AJAX.
          addToCart(productId, variationId, $button, throbber);
        });
      });

      // AJAX function to handle add-to-cart action.
      function addToCart(productId, variationId, $button, throbber) {
        $.ajax({
          url: Drupal.url('maison_fixes/ajax/add'),
          type: 'POST',
          data: {
            product_id: productId,
            variation_id: variationId
          },
          success: function(response) {
            throbber.remove(); // Remove throbber when AJAX request succeeds.
            if (response.status === 'success') {
              // Update the cart block content if it exists.
              if (response.cart_block_html) {
                $('.cart--cart-block').replaceWith(response.cart_block_html);
              }

              // Add a message after overlay-links div
              $button.closest('.product-wrapper').find('.overlay-links').after('<div class="messages messages--status add-to-cart-message">Product added to cart.</div>');
              $button.closest('.mirror-paragraph').find('.container-buttons').after('<div class="messages messages--status add-to-cart-message">Product added to cart.</div>');
            } else {
              alert('An error occurred while adding the product to the cart 1.');
            }
          },
          error: function(xhr, status, error) {
            throbber.remove(); // Remove throbber on AJAX request error.
            alert('An error occurred while adding the product to the cart 2.');
          }
        });
      }

      $(once('removeFromCartBehavior', '.delete-order-item', context)).each(function() {
        $(this).on('click', function(e) {
          e.preventDefault();

          var $button = $(this);
          var $row = $button.closest('tr');
          var orderItemId = $row.find('.views-field-order-item-id').text().trim();

          // Show throbber while processing AJAX request.
          var throbber = $('<div class="ajax-progress ajax-progress-throbber remove-from-cart-ajax"><div class="throbber">&nbsp;</div></div>');
          $button.after(throbber);

          // Handle the remove action via AJAX.
          $.ajax({
            url: Drupal.url('maison_fixes/ajax/remove'),
            type: 'POST',
            data: {
              order_item_id: orderItemId
            },
            success: function(response) {
              throbber.remove();
              if (response.status === 'success') {
                // Update the cart block.
                $row.fadeOut();
                $('#block-cart-2').replaceWith(response.cart_block);
              } else {
                alert('An error occurred while removing the product from the cart.');
              }
            },
            error: function(xhr, status, error) {
              throbber.remove();
              alert('An error occurred while processing your request.');
            }
          });
        });
      });
    }
  };
})(jQuery, Drupal, once);
