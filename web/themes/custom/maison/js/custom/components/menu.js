(function($, Drupal, once) {

  'use strict';

  Drupal.behaviors.menuBurger = {
    attach: function(context, settings) {
        // Burger menu
        const burgerIcon = once('menuBurger', '.burger-icon', context);
        $(burgerIcon).click(function (e) {
          $(this).toggleClass('open');
          $('.menu--main').toggleClass('open');
        });

        // Move menu blocks to mobile menu
        const logo = $("#block-maison-branding").clone();
        const user = $("#block-useraccountmenu");
        const currency = $("#block-currencyblock");
        const social = $("#block-footersocialbookmarks").clone();

        const regionSlideout = once('menuBurger', '.region-slideout', context);
        $(regionSlideout).prepend(logo).append(social);

      // Replacing account link title
      const userLinks = once('menuBurger', '.menu-item--expanded > a[data-drupal-link-system-path="user"]', context);
      $(userLinks).text('');
      const loginLinks = once('menuBurger', '.menu-item--expanded > a[data-drupal-link-system-path="user/login"]', context);
      $(loginLinks).text('');
    }
  };
})(jQuery, Drupal, once);
