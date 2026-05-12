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
                handleCartBlock();
              }

              Drupal.attachBehaviors($('.cart--cart-block')[0], Drupal.settings);

              // Add a message after overlay-links div
              showCartMessage($button.closest('.product-wrapper').find('.overlay-links').parent(), 'Product added to cart.', 'status');
              showCartMessage($button.closest('.mirror-paragraph').find('.container-buttons').parent(), 'Product added to cart.', 'status');
            } else if (response.status === 'error' && response.message) {
              // Custom stock error message
              showCartMessage($button.closest('.product-wrapper').find('.overlay-links').parent(), response.message, 'error');
              showCartMessage($button.closest('.product-wrapper').find('.container-buttons').parent(), response.message, 'error');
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

      $(document).on('click', '.delete-order-item', function(e) {
        e.preventDefault();

        $(once('deleteOrderItem', this)).each(function() {
          var $button = $(this);
          var $row = $button.closest('tr');
          if (!$row.length) {
            $row = $button.closest('.cart-item-block');
          }
          var orderItemId = $row.attr('data-order-item-id') || '';
          var rowAttrMatch = String(orderItemId).match(/\d+/);
          orderItemId = rowAttrMatch ? rowAttrMatch[0] : '';
          var idSelectors = [
            '.views-field-order-item-id',
            '.views-field-order_item_id',
            '.views-field-order-item-id .field-content',
            '.views-field-order_item_id .field-content',
            '[class*="views-field-order-item-id"]',
            '[class*="views-field-order_item_id"]'
          ];
          idSelectors.forEach(function(selector) {
            if (orderItemId) {
              return;
            }
            var raw = $row.find(selector).first().text().trim();
            var match = raw.match(/\d+/);
            if (match) {
              orderItemId = match[0];
            }
          });
          if (!orderItemId) {
            var attrId = $button.attr('data-order-item-id') || $button.data('order-item-id');
            if (attrId) {
              var attrMatch = String(attrId).match(/\d+/);
              if (attrMatch) {
                orderItemId = attrMatch[0];
              }
            }
          }

          // Show throbber while processing AJAX request.
          var throbber = $('<div class="ajax-progress ajax-progress-throbber remove-from-cart-ajax"><div class="throbber" style="position: absolute; right: 10px;">&nbsp;</div></div>');
          $button.after(throbber);
          if (!orderItemId) {
            throbber.remove();
            alert('Unable to identify cart item for removal.');
            return;
          }

          // Handle the remove action via AJAX.
          $.ajax({
            url: Drupal.url('maison_fixes/ajax/remove'),
            type: 'POST',
            data: {
              order_item_id: orderItemId
            },
            success: function (response) {
              throbber.remove();
              if (response.status === 'success') {
                // Update the cart block.
                $row.fadeOut();
                $row.remove();
                const cartBlockFooter = $('.cart--cart-block .view-footer');
                const cartForm = $('.cart-form .field--name-total-price');
                if (response.total_price !== null) {
                  cartBlockFooter.find('.order-total-line__subtotal .order-total-line-value').text(response.total_price);
                  cartForm.find('.order-total-line__subtotal .order-total-line-value').text(response.total_price);
                  cartBlockFooter.find('.order-total-line__total .order-total-line-value').text(response.total_price);
                  cartForm.find('.order-total-line__total .order-total-line-value').text(response.total_price);
                } else {
                  cartBlockFooter.find('.order-total-line__subtotal .order-total-line-value').text("0");
                  cartForm.find('.order-total-line__subtotal .order-total-line-value').text("0");
                  cartBlockFooter.find('.order-total-line__total .order-total-line-value').text("0");
                  cartForm.find('.order-total-line__total .order-total-line-value').text("0");
                }
                if (response.adjustment !== null) {
                  cartBlockFooter.find('.order-total-line__adjustment--tax .order-total-line-value').text(response.adjustment);
                  cartForm.find('.order-total-line__adjustment--tax .order-total-line-value').text(response.adjustment);
                } else {
                  cartBlockFooter.find('.order-total-line__adjustment--tax .order-total-line-value').text("0");
                  cartForm.find('.order-total-line__adjustment--tax .order-total-line-value').text("0");
                }
                if (response.discount) {
                  cartBlockFooter.find('.order-total-line__discount .order-total-line-value').text("-" + response.discount);
                  cartForm.find('.order-total-line__discount .order-total-line-value').text("-" + response.discount);
                } else {
                  cartBlockFooter.find('.order-total-line__discount').remove();
                  cartForm.find('.order-total-line__discount').remove();
                }
                if (response.quantity_item !== null && response.quantity_item > 0) {
                  $('.cart--cart-block').find('.cart-block--summary__count').text(response.quantity_item);
                } else {
                  $('.cart--cart-block').find('.cart-block--summary__count').remove();
                }

                if (cartForm.length > 0 && response.total_price === null) {
                  location.reload();
                }

                $('.block-commerce-cart').addClass('open');
                $('.cart-block--contents').css('transform', 'translateX(0)');
                $('.close-button').removeClass('hidden');
                if ($('.cart-block--contents').length <= 0) {
                  $('.overlay-cart').hide();
                  $('body').removeClass('no-scroll cart-open');
                }
              } else {
                alert('An error occurred while removing the product from the cart.');
              }
            },
            error: function (xhr, status, error) {
              throbber.remove();
              alert('An error occurred while processing your request.');
            }
          });
        });
      });

      $(document).ready(function() {
        handleCartBlock();
      });

      function handleCartBlock() {
        jQuery('.view-commerce-cart-block tr').each(function () {
          let removeButtonBlock = $(this).find('.views-field-remove-button');

          if (removeButtonBlock.length > 0) {
            let variationCartBlock = $(this).find('.variation-cart .field--name-field-image');
            if (variationCartBlock.length > 0) {
              $('.view-commerce-cart-form thead .views-field-remove-button').remove();
              variationCartBlock.append(removeButtonBlock);
            }
          }
        });
      }

      //Animation to show message
      function showCartMessage($container, message, type = 'status') {
        $container.find('.add-to-cart-message').remove();

        const $msg = $('<div class="messages messages--' + type + ' add-to-cart-message">' + message + '</div>');
        $container.append($msg);

        setTimeout(function () {
          $msg.fadeOut(500, function () {
            $(this).remove();
          });
        }, 3000);
      }
    }
  };
})(jQuery, Drupal, once);
