(function($, Drupal) {

  'use strict';

  Drupal.behaviors.menuBurger = {
    attach: function(context, settings) {
      if (screen.width < 992) {
        // Burger menu
        const burgerIcon = $(".burger-icon");
        burgerIcon.once().click(function (e) {
          $(this).toggleClass('open');
          $('.menu--main').toggleClass('open');
        });
        // Move menu blocks to mobile menu
        const currency = $("#block-currencyblock");
        const logo = $("#block-maison-branding").once().clone();
        const user = $("#block-useraccountmenu");

        logo.once().prependTo('.region-slideout');
        user.once().appendTo('.region-slideout');
        currency.once().appendTo('.region-slideout');
        // Overriding cloned parent menu links

      }
    }
  };
})(jQuery, Drupal);
