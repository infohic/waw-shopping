(function ($) {
  // Wait for the DOM to be ready
  $(document).ready(function () {
    var view_header = $('.order-export .view-header');
    $('.order-export .view-filters').after(view_header);


    // Total orders sum
    var totals = $('.order-export .order-total-line__total .order-total-line-value');

    var totals_sum = 0;

    totals.each(function () {
      var rawValue = $(this).text();

      totals_sum += parseFloat(rawValue.replace(/[^0-9.-]+/g, '')) || 0;
    });

    var total_sum = $('<div style="font-weight: bold;" class="orders-totals-label">Total summary:</div>' + '<div class="orders-totals-value">$' + totals_sum.toFixed(2) + '</div>');

    $('.order-export .total-sum').prepend(total_sum);

    // Total orders VAT
    var shipping_totals = $('.order-export .order-total-line__adjustment--shipping .order-total-line-value');

    var shipping_totals_sum = 0;

    shipping_totals.each(function () {
      var shipping_rawValue = $(this).text();

      shipping_totals_sum += parseFloat(shipping_rawValue.replace(/[^0-9.-]+/g, '')) || 0;
    });

    var shipping_total_sum = $('<div style="font-weight: bold;" class="orders-totals-label">Total shipping cost:</div>' + '<div class="orders-totals-value">$' + shipping_totals_sum.toFixed(2) + '</div>');

    $('.order-export .total-shipping').prepend(shipping_total_sum);

    // Total orders VAT
    var vat_totals = $('.order-export .order-total-line__adjustment--tax .order-total-line-value');

    var vat_totals_sum = 0;

    vat_totals.each(function () {
      var vat_rawValue = $(this).text();

      vat_totals_sum += parseFloat(vat_rawValue.replace(/[^0-9.-]+/g, '')) || 0;
    });

    // Create a new <div> element with the sum
    var vat_total_sum = $('<div style="font-weight: bold;" class="orders-totals-label">Total VAT:</div>' + '<div class="orders-totals-value">$' + vat_totals_sum.toFixed(2) + '</div>');

    $('.order-export .total-vat').prepend(vat_total_sum);

    // Total orders profit
    // Select all the profit elements with the specified class within "order-export"
    var profits = $('.order-export td.views-field-nothing');

    var profit_sum = 0;

    profits.each(function () {
      // Parse the text content of the <td> element as a float and add it to the sum
      profit_sum += parseFloat($(this).text()) || 0;
    });

    // Create a new <div> element with the sum
    var total_profit = $('<div style="font-weight: bold;" class="orders-profit-label">Total profit:</div>' + '<div class="orders-profit-value">$' + profit_sum.toFixed(2) + '</div>');

    // Insert the new <div> element after the "view-filters" div within "order-export"
    $('.order-export .total-profit').prepend(total_profit);

    // Total orders cost price ex

    var totals_tax_ex = $('.order-export td.views-field-nothing-2');

    var totals_tax_ex_sum = 0;

    totals_tax_ex.each(function () {
      // Parse the text content of the <td> element as a float and add it to the sum
      totals_tax_ex_sum += parseFloat($(this).text()) || 0;
    });

    // Create a new <div> element with the sum
    var totals_all = $('<div style="font-weight: bold;" class="orders-profit-label">Total summary(EX VAT):</div>' + '<div class="orders-profit-value">$' + totals_tax_ex_sum.toFixed(2) + '</div>');

    // Insert the new <div> element after the "view-filters" div within "order-export"
    $('.order-export .total-sum-tax-ex').prepend(totals_all);

    // Total orders cost price ex

    var cost_totals_tax_ex = $('.order-export td.views-field-nothing-1');

    var cost_totals_tax_ex_sum = 0;

    cost_totals_tax_ex.each(function () {
      // Parse the text content of the <td> element as a float and add it to the sum
      cost_totals_tax_ex_sum += parseFloat($(this).text()) || 0;
    });

    // Create a new <div> element with the sum
    var cost_totals_all = $('<div style="font-weight: bold;" class="orders-profit-label">Total cost price(EX VAT):</div>' + '<div class="orders-profit-value">$' + cost_totals_tax_ex_sum.toFixed(2) + '</div>');

    // Insert the new <div> element after the "view-filters" div within "order-export"
    $('.order-export .cost-total-sum-tax-ex').prepend(cost_totals_all);

    // Total orders item quantity

    var quantities = $('.order-export tfoot td.views-field-quantity');

    var q_sum = 0;

    quantities.each(function () {
      // Parse the text content of the <td> element as a float and add it to the sum
      q_sum += parseFloat($(this).text()) || 0;
    });

    var total_quantity = $('<div style="font-weight: bold;" class="orders-quantity-label">Total items quantity:</div>' + '<div class="orders-quantity-value">' + q_sum.toFixed(0) + '</div>');

    $('.order-export .total-quantity').prepend(total_quantity);
  });
})(jQuery);
