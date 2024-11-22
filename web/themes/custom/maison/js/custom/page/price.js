(function($, Drupal, once) {

  'use strict';

  Drupal.behaviors.price = {
    attach: function(context, settings) {
      let product_cards = $('.products .product-wrapper.row', context);

      product_cards.each(function() {
        let original_price = $(this).find('.original-price');
        let final_price = $(this).find('.final-price');
        let discount_price = $(this).find('.field--name-field-price-original');

        if (original_price.length > 0) {
          // If original price is present, apply additional styling
          $(once('price', this)).find('.gallery-section').append('<div class="sale-label">S A L E</div>');
          original_price.css('text-decoration', 'line-through');
          final_price.css('background', '#ff4747');
        }
        if (discount_price.length > 0) {
          $(once('price', this)).find('.gallery-section').append('<div class="discount-block"><div class="discount-label">Sale</div></div>');
          $(this).find('.discount-label').show();
          final_price.css('color', '#000');
          final_price.css('font-weight', '700');
          $(this).find('.field--name-price').css({
            'position': 'absolute',
            'left': '50%',
            'transform': 'translateX(-50%)'
          });
        } else {
          $(this).find('.discount-label').hide();
        }
      });

      //Discount price for product block
      let product_block = $('.paragraph--type--product-block', context);

      product_block.each(function() {
        let original_price = $(this).find('.original-price');
        let final_price = $(this).find('.final-price');
        let discount_price = $(this).find('.field--name-field-price-original');

        if (original_price.length > 0) {
          // If original price is present, apply additional styling
          $(once('price', this)).find('.image a').append('<div class="sale-label">S A L E</div>');
          original_price.css('text-decoration', 'line-through');
          final_price.css('background', '#ff4747');
        }
        if (discount_price.length > 0) {
          $(once('price', this)).find('.image a').append('<div class="discount-label">Sale</div>');
          $(this).find('.discount-label').show();
          discount_price.css('text-decoration', 'line-through');
          final_price.css('color', '#000');
          final_price.css('font-weight', '700');
        } else {
          $(this).find('.discount-label').hide();
        }
      });

      let full_default_price = $('.product-full .price .original-price', context);
      let full_sale_price = $('.product-full .price .final-price', context);
      let full_discount_price = $('.product-full .field--name-field-price-original', context);
      let timer = $('.product-full .timer', context);
      let endDate = $(".field--name-field-promo-end-date", context);
      endDate.css('display', 'none');

      for (let i = 0; i < full_default_price.length; i++) {
        if (full_default_price.get([i]).innerHTML !== full_sale_price.get([i]).innerHTML) {
          $(full_sale_price.get([i])).show().css('color', '#ff4747');
        }
      }
      if (full_discount_price.length !== 0) {
        full_sale_price.css('color', '#ff4747');
      } else {
        full_sale_price.css('color', '#383739');
      }
      if (endDate.length !== 0) {
        timer.css('display', 'block');

        function updateTimer() {
          let targetEndDate = new Date(endDate.text());
          let currentDate = new Date();

          let timeDifference = targetEndDate - currentDate;

          let days = Math.floor(timeDifference / (1000 * 60 * 60 * 24));
          let hours = Math.floor((timeDifference % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
          let minutes = Math.floor((timeDifference % (1000 * 60 * 60)) / (1000 * 60));
          let seconds = Math.floor((timeDifference % (1000 * 60)) / 1000);

          if (days <= 0 && hours <= 0 && minutes <= 0 && seconds <= 0) {
            clearInterval(timerInterval);
            $("#days").text("00");
            $("#hours").text("00");
            $("#minutes").text("00");
            $("#seconds").text("00");

            reloadBlock();
            return;
          }

          $("#days").text(padNumber(days));
          $("#hours").text(padNumber(hours));
          $("#minutes").text(padNumber(minutes));
          $("#seconds").text(padNumber(seconds));
        }

        function padNumber(number) {
          return number.toString().padStart(2, "0");
        }

        function reloadBlock() {
          const blockId = '.price-promotion-checker-block';
          $.ajax({
            url: window.location.href,
            success: function (data) {
              const newContent = $(data).find(blockId).html();
              $(blockId).html(newContent);
            }
          });
        }

        updateTimer();
        let timerInterval = setInterval(updateTimer, 5);
      } else {
        timer.css('display', 'none');
      }
    }
  };
})(jQuery, Drupal, once);
