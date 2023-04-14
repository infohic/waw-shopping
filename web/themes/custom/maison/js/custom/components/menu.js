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
        const social = $("#block-socialbookmarks");
        const email = $('#block-contactinfoinheader');
        email.once().appendTo('.region-slideout');
        social.once().appendTo('.region-slideout');
      }
    }
  };
})(jQuery, Drupal);
