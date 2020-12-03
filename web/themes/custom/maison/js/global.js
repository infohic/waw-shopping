/**
 * @file
 * Global utilities.
 *
 */
(function($, Drupal) {

  'use strict';

  Drupal.behaviors.global = {
    attach: function(context, settings) {
      if ($('.region-header').hasClass('center-header')) {
        $('.region-header .logo-img').addClass('col-md-12');
        $('.region-header .menu--main').addClass('col-md-7');
        $('.region-header .menu--account').addClass('col-md-5');
      }
      if ($('.region-header').hasClass('left-header')) {
        $('.region-header .logo-img').addClass('col-md-4');
        $('.region-header .menu--main').addClass('col-md-4');
        $('.region-header .menu--account').addClass('col-md-4');
      }

      //bottom product slider
      $(context).find('.slider .view-content').slick({
        slidesToShow: 1,
        slidesToScroll: 1,
        arrows: true,
        fade: false,
        adaptiveHeight: false,
        infinite: true,
        prevArrow: '<div class="prev-arrow"></div>',
        nextArrow: '<div class="next-arrow"></div>',
        dots: true,
        useTransform: true,
        speed: 400,
        cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
        responsive: [{
          breakpoint: 992,
          settings: {
            adaptiveHeight: true,
          }
        }]
      });
    }
  };
})(jQuery, Drupal);
