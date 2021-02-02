/**
 * @file
 * Global utilities.
 *
 *
 */
(function($, Drupal) {

  'use strict';

  Drupal.behaviors.popUp = {
    attach: function(context, settings) {
      $('.path-cart .view-commerce-cart-form td.views-field-remove-button').once().prepend('<a href="#" class="remove-item"></a>');
      $('.remove-item').click(function () {
        let id = $(this).parent().find('.delete-order-item')[0].id;
        $(this).attr('data-toggle', 'modal').attr('data-target', '#exampleModal');
        $('.modal .btn-yes').click(function () {
          $('#' + id).click();
        });
      });
    }
  };
})(jQuery, Drupal);
