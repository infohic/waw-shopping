(function($, Drupal) {

  'use strict';

  Drupal.behaviors.price = {
    attach: function(context, settings) {
      // Price sale
      let default_price = $('.products .default-price .field--name-price');
      let sale_price = $('.products .promotion-price .field--name-price');
      sale_price.hide();
      let product_card = $('.products .overlay-wrapper');
      for(let i = 0; i < default_price.length; i++){
        if (default_price.get([i]).innerHTML !== sale_price.get([i]).innerHTML)  {
          $(sale_price.get([i])).show().css('background', '#ff4747');
          $(default_price.get([i])).show().css('text-decoration', 'line-through');
          $(product_card.get([i])).once().append('<div class="sale-label">S A L E</div>');
        }
      }

      let full_default_price = $('.product-full .views-field-price__number .field-content');
      let full_sale_price = $('.product-full .views-field-price__number-1 .field-content');
      full_sale_price.hide();
      for(let i = 0; i < full_default_price.length; i++){
        if (full_default_price.get([i]).innerHTML !== full_sale_price.get([i]).innerHTML)  {
          $(full_sale_price.get([i])).show().css('background', '#ff4747');
          $(full_default_price.get([i])).show().css('text-decoration', 'line-through');
        }
      }
    }
  };
})(jQuery, Drupal);
