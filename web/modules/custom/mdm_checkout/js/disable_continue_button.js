(function ($, Drupal) {
  Drupal.behaviors.hideAndDisableContinueButton = {
    attach: function (context, settings) {
      // Target the "Continue to Review" input and the shipping information container.
      var continueButton = $('[data-drupal-selector="edit-actions-next"]', context);
      // var shippingInfoContainer = $('[data-drupal-selector="edit-shipping-information-shipments"]', context);

      // function toggleButton() {
      //   // Check if the shipping information container is empty.
      //   if (shippingInfoContainer.is(':empty')) {
      //     // Hide the button if the container is empty.
      //     continueButton.hide();
      //   } else {
      //     // Show the button if the container has content.
      //     continueButton.show();
      //   }
      // }

      function handleAjaxEvents() {
        // Disable the button when an AJAX request starts.
        $(document).ajaxStart(function () {
          continueButton.prop('disabled', true);
        });

        // Enable the button when all AJAX requests are complete.
        $(document).ajaxComplete(function () {
          continueButton.prop('disabled', false);
        });
      }

      // // Initialize button state on page load.
      // toggleButton();
      handleAjaxEvents();

      // // Bind events to monitor changes in the shipping information container.
      // shippingInfoContainer.on('DOMSubtreeModified', function () {
      //   toggleButton();
      // });
    }
  };
})(jQuery, Drupal);
