(function($, Drupal, once) {

  'use strict';

  Drupal.behaviors.variationAjaxFix = {
    attach: function (context, settings) {
      if ($(document).find('.path-shop').length > 0 || $(document).find('.path-taxonomy').length > 0 || $(document).find('.path-frontpage').length > 0) {
        $(once('variationAjaxFix', '.attribute-widgets input', context)).each(function () {
          $(this).on('click', function (e) {
            e.preventDefault();

            let attributeInput = $(this).closest('.attribute-widgets').find('input');

            attributeInput.each(function() {
              attributeInput.removeAttr('checked');
              attributeInput.addClass('not-active');
              attributeInput.removeClass('active');
              attributeInput.prop('checked', false);
            });
            $(this).attr('checked', 'checked');
            $(this).removeClass('not-active');
            $(this).addClass('active');
            $(this).prop('checked', true);

            var form = $(this).closest('.product-id');
            var productId = form.attr('data-drupal-selector');
            var attributeValue = $(this).val();
            const product = $(this).closest('.product-wrapper');
            var name = $(this).attr('name');
            var nameMatch = name.match(/\[attributes\]\[([^\]]+)\]/);

            if (!nameMatch) {
              console.error('Failed to get attribute field name.');
              return;
            }
            var attributeField = nameMatch[1];

            var $button = $(this);

            // Show throbber while processing AJAX request.
            var throbber = $('<div class="ajax-progress ajax-progress-throbber add-to-cart-ajax"><div class="throbber">&nbsp;</div></div>');
            $button.after(throbber);

            $.ajax({
              url: Drupal.url('custom-variation/load'),
              type: 'POST',
              data: {
                product_id: productId,
                attribute_field: attributeField,
                attributes: attributeValue
              },
              dataType: 'json',
              success: function (response) {
                throbber.remove();
                if (response.success) {
                  product.find('.final-price').text(response.price);
                  if ( product.find('.field--name-field-price-original').length > 0) {
                    product.find('.field--name-field-price-original').text(response.price_original);
                  }
                  if ( product.find('.discount-percent').length > 0) {
                    product.find('.percent-off').text(response.discount_percent + "% off");
                  }
                  product.find('.field--name-title').text(response.title);
                  product.find('.gallery-section .field--name-field-image').html(response.main_image);
                  product.find('.gallery-section .field--name-field-gallery').html(response.gallery_image);
                  product.find('.add-to-cart-link').attr('data-variation', response.variation_id).data('variation', response.variation_id);
                }
              },
              error: function (xhr) {
                console.error('AJAX error:', xhr);
              }
            });
          });
        });
      }
    }
  };
})(jQuery, Drupal, once);
