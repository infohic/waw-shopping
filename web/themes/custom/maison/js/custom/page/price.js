(function($, Drupal) {

  'use strict';

  Drupal.behaviors.price = {
    attach: function(context, settings) {
      // Price sale
      let default_price = $('.products .price .original-price');
      let sale_price = $('.products .price .final-price');
      let product_card = $('.products .overlay-wrapper');
      default_price.hide();

      for(let i = 0; i < default_price.length; i++){
        if (default_price.get([i]).innerHTML !== sale_price.get([i]).innerHTML)  {
          $(default_price.get([i])).show().css('text-decoration', 'line-through');
          $(product_card.get([i])).once().append('<div class="sale-label">S A L E</div>');
          $(sale_price.get([i])).show().css('background', '#ff4747');
        }
      }

      let full_default_price = $('.product-full .price .original-price');
      let full_sale_price = $('.product-full .price .final-price');
      for(let i = 0; i < full_default_price.length; i++){
        if (full_default_price.get([i]).innerHTML !== full_sale_price.get([i]).innerHTML)  {
          $(full_sale_price.get([i])).show().css('color', '#ff4747');
        }
      }
    }
  };
})(jQuery, Drupal);
