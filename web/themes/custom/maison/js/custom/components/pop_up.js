/**
 * @file
 * Global utilities.
 *
 */
(function($, Drupal, once) {

  'use strict';

  Drupal.behaviors.popUp = {
    attach: function(context, settings) {
      // Use 'once' to ensure this is only applied once per element.
      const cartRemoveButtons = once('popUp', '.path-cart .view-commerce-cart-form td.views-field-remove-button', context);

      // Check if there are any elements returned by 'once'.
      if (cartRemoveButtons.length > 0) {
        $(cartRemoveButtons).prepend('<a href="#" class="remove-item"></a>');

        // Add click handler to '.remove-item' only once.
        $(once('popUp', '.remove-item', context)).click(function (event) {
          event.preventDefault(); // Prevent the default anchor click behavior.
          let deleteButton = $(this).parent().find('.delete-order-item')[0];

          if (deleteButton) {
            let id = deleteButton.id;
            $(this).attr('data-toggle', 'modal').attr('data-target', '#exampleModal');

            // Add click handler to '.btn-yes' inside the modal only once.
            $(once('popUp', '.modal .btn-yes', context)).click(function () {
              // Check if the delete button still exists before attempting to click it.
              let deleteButtonAfter = $('#' + id)[0];
              if (deleteButtonAfter) {
                deleteButtonAfter.click();
              } else {
                console.error('Delete button not found for ID:', id);
              }
            });
          } else {
            console.error('Delete button not found for the clicked item.');
          }
        });
      }
    }
  };
})(jQuery, Drupal, once);
