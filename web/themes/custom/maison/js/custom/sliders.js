(function($, Drupal) {

  'use strict';

  Drupal.behaviors.sliders = {
    attach: function(context, settings) {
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

      $(context).find('.field--name-field-slider').slick({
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
          responsive: [{
            breakpoint: 576,
            settings: {
              centerMode: true,
              variableWidth: false,
            }
          }]
        });
      }
    }
  };
})(jQuery, Drupal);
