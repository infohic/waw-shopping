(function($, Drupal) {

  'use strict';

  Drupal.behaviors.price = {
    attach: function(context, settings) {
      let product_cards = $('.products .product-wrapper.row');

      product_cards.each(function() {
        let original_price = $(this).find('.original-price');
        let final_price = $(this).find('.final-price');
        let discount_price = $(this).find('.field--name-field-original-price');
        console.log(discount_price);

        if (original_price.length > 0) {
          // If original price is present, apply additional styling
          $(this).find('.gallery-section').once().append('<div class="sale-label">S A L E</div>');
          original_price.css('text-decoration', 'line-through');
          final_price.css('background', '#ff4747');
        }
        if (discount_price.length > 0) {
          $(this).find('.gallery-section').once().append('<img alt="discount" src="/themes/custom/maison/images/discount.png" class="discount-label"/>');
        }
      });

      let full_default_price = $('.product-full .price .original-price');
      let full_sale_price = $('.product-full .price .final-price');
      let full_discount_price = $('.product-full .field--name-field-original-price');

      for(let i = 0; i < full_default_price.length; i++){
        if (full_default_price.get([i]).innerHTML !== full_sale_price.get([i]).innerHTML) {
          $(full_sale_price.get([i])).show().css('color', '#ff4747');
        }
      }
      if (full_discount_price.length !== 0) {
        full_sale_price.css('color', '#ff4747');
      }
    }
  };
})(jQuery, Drupal);
