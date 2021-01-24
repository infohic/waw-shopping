(function($, Drupal) {

  'use strict';

  Drupal.behaviors.formElements = {
    attach: function(context, settings) {
      // Added plus and minus button for number input
      let checkoutSubmit = $(context).find('[data-drupal-selector="edit-checkout"]');
      checkoutSubmit.clone().appendTo( $('.view-commerce-cart-form .field--name-total-price') );

      $('.plus').once('global').on('click', function () {
        let input = $(this).parent().find('.form-number');
        input.val(parseInt(input.val()) + 1);
      });
      $('.minus').once('global').on('click', function () {
        let input = $(this).parent().find(".form-number");
        input.val(parseInt(input.val()) - 1);
        if (input.val() == 0) {
          input.val(1);
        }
      });

    //  Remove item message

    }
  };
})(jQuery, Drupal);
