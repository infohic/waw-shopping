(function($, Drupal, once) {
  'use strict';

  Drupal.behaviors.quantityUpdate = {
    attach: function (context, settings) {

      //Change quantity max value (shouldn't be more than in stock it's)
      function quantityStock() {
        $('.stock-block', context).each(function () {
          const stock = $(this);
          const stockValue = stock.find('.qty-stock').text().trim();
          const stockValueProd = stock.find('.field__item').text().trim();
          const quantityFieldProd = stock.closest('.product-full').find('.field--name-quantity input');
          if (quantityFieldProd.length) {
            quantityFieldProd.attr('max', stockValueProd);
          }

          var quantityField = stock.closest('tr').find('.views-field-edit-quantity input');
          if (!quantityField.length) {
            quantityField = stock.closest('.cart-item-block').find('.views-field-edit-quantity input');
          }
          if (quantityField.length) {
            quantityField.attr('max', stockValue);
          }
        });
      }
      $(document).ready(function () {
        quantityStock();
      });
      $(document).ajaxSuccess(function(event, xhr, settings) {
        quantityStock();
      });

      $(once('quantity-handlers', context.querySelectorAll('.minus, .plus'))).on('click', function (event) {
        const button = event.currentTarget;
        var row = button.closest('tr');
        if (!row) {
          row = button.closest('.cart-item-block');
        }
        var $row = $(row);
        var orderItemId = $row.find('.views-field-order-item-id').text().trim();

        if (button.classList.contains("minus") || button.classList.contains("plus")) {
          const wrapper = button.closest(".number-wrapper");
          var quantity_field = $row.find('.views-field-quantity');
          if (wrapper) {
            const inputField = wrapper.querySelector(".number-input");
            const minValue = parseInt(inputField.min) || 1;
            const maxValue = parseInt(inputField.max) || Number.MAX_SAFE_INTEGER;
            let currentValue = parseInt(inputField.value) || 0;

            if (button.classList.contains("minus") && currentValue > minValue) {
              inputField.value = currentValue - 1;
              inputField.dispatchEvent(new Event("input"));
              inputField.dispatchEvent(new Event('change'));
              const quantity = inputField.value;
              const newQuantity = `${quantity} x`;
              quantity_field.text(newQuantity);
              updateCartQuantity(orderItemId, quantity);
            } else if (button.classList.contains("plus") && currentValue < maxValue) {
              inputField.value = currentValue + 1;
              inputField.dispatchEvent(new Event("input"));
              inputField.dispatchEvent(new Event('change'));
              const quantity = inputField.value;
              const newQuantity = `${quantity} x`;
              quantity_field.text(newQuantity);
              updateCartQuantity(orderItemId, quantity);
            }
          }
        }
      });

      document.addEventListener("input", function (event) {
        const inputField = event.target;

        if (inputField.classList.contains("number-input")) {
          const minValue = parseInt(inputField.min) || 1;
          const maxValue = parseInt(inputField.max) || Number.MAX_SAFE_INTEGER;
          let value = parseInt(inputField.value);

          if (isNaN(value) || value < minValue) {
            inputField.value = minValue;
          } else if (value > maxValue) {
            inputField.value = maxValue;
          }
        }
      });

      function updateCartQuantity(productId, quantity) {
        fetch("/maison_fixes/ajax/updateCartQuantity", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest",
          },
          body: JSON.stringify({product_id: productId, quantity: quantity}),
        })
          .then((response) => {
            if (!response.ok) {
              throw new Error("Can't update cart");
            }
            return response.json();
          })
          .then((response) => {
            if (response.status === "success") {
              const cartBlockFooter = $('.cart--cart-block .view-footer');
              const cartForm = $('.cart-form .field--name-total-price');
              if (response.total_price !== null) {
                cartBlockFooter.find('.order-total-line__subtotal .order-total-line-value').text(response.total_price);
                cartBlockFooter.find('.order-total-line__total .order-total-line-value').text(response.total_price);
                cartForm.find('.order-total-line__subtotal .order-total-line-value').text(response.total_price);
                cartForm.find('.order-total-line__total .order-total-line-value').text(response.total_price);
              }
              if (response.adjustment !== null) {
                cartBlockFooter.find('.order-total-line__adjustment .order-total-line-value').text(response.adjustment);
                cartForm.find('.order-total-line__adjustment--tax .order-total-line-value').text(response.adjustment);
              }
              if (response.discount !== null) {
                cartBlockFooter.find('.order-total-line__discount .order-total-line-value').text("-" + response.discount);
                cartForm.find('.order-total-line__discount .order-total-line-value').text("-" + response.discount);
              }
              if (response.quantity_item !== null && response.quantity_item > 0) {
                $('.cart--cart-block').find('.cart-block--summary__count').text(response.quantity_item);
              }
              $(".views-field-order-item-id").each(function () {
                const text = $(this).text().trim();
                if (text === productId) {
                  if (response.total_item_price !== null) {
                    $(this).closest(".cart-item-block").find(".views-field-unit-price__number").text(response.total_item_price);
                    $(this).closest("tr").find(".views-field-total-price__number").text(response.total_item_price);
                  }
                }
              });
            } else {
              console.error(response.message);
            }
          })
          .catch((error) => {
            console.error("Error:", error);
          });
      }
    }
  };
})(jQuery, Drupal, once);
