(function($, Drupal, once) {

  'use strict';

  Drupal.behaviors.checkoutHandler = {
    attach: function (context, settings) {
      if ($('body').hasClass('path-checkout')) {
        jQuery(document).ready(function ($) {
          // Function to open the form and skip validation when clicking the "edit" button
          function openEditForm() {
            var editButton = $("[data-drupal-selector='edit-shipping-information-shipping-profile-edit-button']");

            if (editButton.length) {
              console.log("Button found! Opening form without submitting...");

              // Find the form that contains the button
              var form = editButton.closest("form");

              // Set a hidden input value to flag skipping validation (without triggering form submission)
              form.find('input[name="skip_validation"]').val('1');

              // Simulate the edit button click (to open the form but not submit it)
              editButton.trigger("mousedown");
              editButton.trigger("mouseup");
              editButton.trigger("click");

              // Prevent form submission for the "edit" button (disable submit)
              form.on('submit', function (event) {
                if (form.find('input[name="skip_validation"]').val() === '1') {
                  event.preventDefault(); // Prevent form submission when editing
                }
              });
            }
          }

          // Trigger the edit button click when the document is ready
          openEditForm();

          // Set up a MutationObserver to ensure the "edit" button click works even with dynamic DOM changes
          var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
              if (mutation.type === "childList") {
                console.log("DOM changed, checking for button...");
                openEditForm();
              }
            });
          });

          observer.observe(document.body, {childList: true, subtree: true});

        });
      }
    }
  };
})(jQuery, Drupal, once);
