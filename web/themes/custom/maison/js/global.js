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
      }
      if ($('.region-header').hasClass('left-header')) {
        $('.region-header .logo-img').addClass('col-md-4');
        $('.region-header .menu--main').addClass('col-md-4');
        $('.region-header .menu--account').addClass('col-md-4');
      }
      $(document).ready(function(){
        $('.search').click(function(){
          $('.search form').toggleClass('active');
        });
      });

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

      $(context).find('.product-full .view-content').slick({
        slidesToShow: 1,
        slidesToScroll: 1,
        arrows: true,
        fade: false,
        adaptiveHeight: false,
        infinite: true,
        prevArrow: '<div class="prev-arrow"><span>PREV</span></div>',
        nextArrow: '<div class="next-arrow"><span>NEXT</span></div>',
        dots: false,
        useTransform: true,
        speed: 400,
        cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
        responsive: [{
          breakpoint: 992,
          settings: {
            adaptiveHeight: true,
            arrows: false,
          }
        }]
      });

      if (screen.width < 992) {
        $('.footer-first-container').addClass('col-md-12');

        const burgerIcon = $(".burger-icon");
        burgerIcon.click(function(e){
          $(this).toggleClass('open');
          $('.menu--main').toggleClass('open');
        });
      }

      if (screen.width < 768) {
        $(context).find('.articles-content .view-content').slick({
          slidesToShow: 1,
          slidesToScroll: 1,
          arrows: false,
          fade: false,
          adaptiveHeight: false,
          infinite: true,
          dots: false,
          useTransform: true,
          speed: 400,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
        });

        $(context).find('.view-id-categories .view-content').slick({
          slidesToShow: 1,
          // centerMode: true,
          variableWidth: true,
          infinite: false,
          slidesToScroll: 1,
          centerPadding: 0,
          arrows: false,
          fade: false,
          adaptiveHeight: false,
          dots: false,
          useTransform: true,
          speed: 400,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
        });
      }
    }
  };
})(jQuery, Drupal);
