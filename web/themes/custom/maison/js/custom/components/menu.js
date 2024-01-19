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
        const logo = $("#block-maison-branding").clone();
        const user = $("#block-useraccountmenu");
        const currency = $("#block-currencyblock");
        const social = $("#block-footersocialbookmarks");

        $('.region-slideout').once().prepend(logo).append(social);
      }

      // Replacing account link title
      $('.menu-item--expanded > a[data-drupal-link-system-path="user"]').once().text('');
      $('.menu-item--expanded > a[data-drupal-link-system-path="user/login"]').once().text('');
    }
  };
})(jQuery, Drupal);
