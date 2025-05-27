(function($, Drupal, once) {

  'use strict';

  Drupal.behaviors.formElements = {
    attach: function(context, settings) {
      // Added plus and minus button for number input
      let checkoutSubmit = $(context).find('[data-drupal-selector="edit-checkout"]');
      checkoutSubmit.appendTo($('.view-commerce-cart-form .field--name-total-price'));

      $(document).ajaxComplete(function () {
        checkoutSubmit.appendTo($('.view-commerce-cart-form .field--name-total-price'));
      });

      // Handle plus button click
      $(once('global', '.plus', context)).on('click', function () {
        let input = $(this).parent().find('.form-number');
        input.val(parseInt(input.val()) + 1);
      });

      // Handle minus button click
      $(once('global', '.minus', context)).on('click', function () {
        let input = $(this).parent().find(".form-number");
        input.val(parseInt(input.val()) - 1);
        if (input.val() === 0) {
          input.val(1);
        }
      });

      // Additional code for remove item message, if any, can go here
    }
  };
})(jQuery, Drupal, once);
