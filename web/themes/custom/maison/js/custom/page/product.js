(function($, Drupal) {

  'use strict';

  Drupal.behaviors.product = {
    attach: function(context, settings) {
      document.querySelectorAll('.add-to-cart-link').forEach(function(link) {
        link.addEventListener('click', function() {
          var productId = this.getAttribute('data-product');
          var variationId = this.getAttribute('data-variation');
          window.location.href = '/add-to-cart/' + productId + '/' + variationId;
        });
      });

      $(".block-views-blockproduct-blocks-block-2 .row .views-row:not(:last-child)").once().after('<div class="plus"><p>+</p></div>');
    }
  };
})(jQuery, Drupal);
