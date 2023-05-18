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
        const logo = $("#block-maison-branding").once().clone();
        const user = $("#block-useraccountmenu");
        const currency = $("#block-currencyblock");
        const social = $("#block-footersocialbookmarks");

        logo.once().prependTo('.region-slideout');
        user.once().appendTo('.region-slideout');
        currency.once().appendTo('.region-slideout');
        $('.region-slideout').append(social);


      }
    }
  };
})(jQuery, Drupal);
