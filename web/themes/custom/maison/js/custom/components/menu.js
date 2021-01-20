(function($, Drupal) {

  'use strict';

  Drupal.behaviors.menuBurger = {
    attach: function(context, settings) {
      if (screen.width < 992) {
        // Burger menu
        const burgerIcon = $(".burger-icon");
        burgerIcon.click(function (e) {
          $(this).toggleClass('open');
          $('.menu--main').toggleClass('open');
        });
      }
    }
  };
})(jQuery, Drupal);
