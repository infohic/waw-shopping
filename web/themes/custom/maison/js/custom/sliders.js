(function($, Drupal) {

  'use strict';

  Drupal.behaviors.sliders = {
    attach: function(context, settings) {

      $(document).ready(function ($) {
        let paragraphFullwidth = $('.paragraph--type--fullwidth-slider .field--name-field-slide', context);
        if (paragraphFullwidth.length > 0 && !paragraphFullwidth.hasClass('slick-initialized')) {
          paragraphFullwidth.slick({
            slidesToShow: 1,
            slidesToScroll: 1,
            arrows: false,
            fade: false,
            adaptiveHeight: false,
            infinite: true,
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

        $(context).find('.paragraph--type--product-slider-block .field--name-field-slide').slick({
          slidesToShow: 1,
          slidesToScroll: 1,
          arrows: true,
          fade: false,
          adaptiveHeight: false,
          infinite: true,
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
          dots: false,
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
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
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

        $(context).find('.field--name-field-testimonial-text').slick({
          slidesToShow: 1,
          slidesToScroll: 1,
          arrows: false,
          fade: false,
          adaptiveHeight: false,
          infinite: true,
          dots: true,
          useTransform: true,
          speed: 400,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
        });

        $(context).find('.product-full .view-content').slick({
          slidesToShow: 1,
          slidesToScroll: 1,
          arrows: true,
          fade: false,
          adaptiveHeight: false,
          infinite: true,
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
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

        $(context).find('.highlights-block').slick({
          slidesToShow: 3,
          slidesToScroll: 1,
          arrows: false,
          fade: false,
          adaptiveHeight: false,
          infinite: true,
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
          dots: false,
          useTransform: true,
          speed: 400,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
          responsive: [{
            breakpoint: 768,
            settings: {
              slidesToShow: 1,
              arrows: true,
            }
          }]
        });

        let galleryMainImg = $('.gallery-main-image', context);
        if (galleryMainImg.length > 0 && !galleryMainImg.hasClass('slick-initialized')) {
          galleryMainImg.slick({
            lazyLoad: 'ondemand',
            slidesToShow: 1,
            slidesToScroll: 1,
            infinite: true,
            arrows: false,
            fade: true,
            verticalSwiping: false,
            responsive: [{
              breakpoint: 768,
              settings: {
                dots: true,
              }
            }]
          });

          galleryMainImg.on('beforeChange', function (event, slick, currentSlide, nextSlide) {
            $('.gallery-slider .slick-slide').removeClass('active');
            $('.gallery-slider .slick-slide[data-slick-index="' + nextSlide + '"]').addClass('active');
          });
        }

        let gallerySliderImg = $('.gallery-slider', context);
        if (gallerySliderImg.length > 0 && !gallerySliderImg.hasClass('slick-initialized')) {
          gallerySliderImg.slick({
            slidesToShow: 4,
            slidesToScroll: 4,
            asNavFor: '.gallery-main-image',
            vertical: true,
            verticalSwiping: true,
            horizontalSwiping: false,
            arrows: true,
            infinite: false,
            nextArrow: '<div class="gallery-arrow"><span>⌃</span></div>',
          });

          $('.gallery-slider .slick-slide').on('click', function (e) {
            e.preventDefault();
            var index = $(this).data('slick-index');
            $('.gallery-main-image').slick('slickGoTo', index);
          });

          $('.gallery-slider .slick-slide[data-slick-index="0"]').addClass('active');
        }

        document.querySelectorAll('.youtube-thumbnail').forEach(thumbnail => {
          thumbnail.addEventListener('click', function () {
            var iframe = document.createElement('iframe');
            iframe.src = this.dataset.video;
            iframe.width = '100%';
            iframe.height = 'auto';
            iframe.frameBorder = '0';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
            iframe.allowFullscreen = true;
            this.parentNode.replaceChild(iframe, this);
          });
        });

        $(context).find('.field--name-field-cards').slick({
          slidesToShow: 3,
          slidesToScroll: 1,
          arrows: true,
          fade: false,
          adaptiveHeight: false,
          infinite: true,
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
          dots: false,
          useTransform: true,
          speed: 400,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
          responsive: [{
            breakpoint: 768,
            settings: {
              slidesToShow: 1,
            }
          }]
        });

        $(context).find('.page-node-type-page .node__content .about-us-image').slick({
          slidesToShow: 1,
          slidesToScroll: 1,
          lazyLoad: 'ondemand',
          arrows: false,
          fade: true,
          adaptiveHeight: false,
          infinite: true,
          autoplay: true,
          autoplaySpeed: 2500,
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
          dots: false,
          useTransform: true,
          speed: 3000,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
        });

        $(context).find('.categories-view .view-content').slick({
          slidesToShow: 6,
          slidesToScroll: 1,
          arrows: true,
          fade: false,
          adaptiveHeight: false,
          infinite: true,
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
          dots: false,
          useTransform: true,
          speed: 400,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
          responsive: [
            {
              breakpoint: 1200,
              settings: {
                slidesToShow: 5,
                arrows: true,
              }
            },
            {
              breakpoint: 768,
              settings: {
                slidesToShow: 4,
              }
            },
            {
              breakpoint: 676,
              settings: {
                slidesToShow: 3,
              }
            },
            {
              breakpoint: 576,
              settings: {
                slidesToShow: 2,
              }
            }]
        });

        let paragraphSlider = $('.paragraph-slider', context);
        let productSlider = $(context).find('.products-slider .view-content');
        if (screen.width > 992) {
          if (paragraphSlider.length > 0 && !paragraphSlider.hasClass('slick-initialized')) {
            paragraphSlider.slick({
              slidesToShow: 6,
              slidesToScroll: 1,
              arrows: true,
              fade: false,
              adaptiveHeight: false,
              infinite: true,
              prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
              nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
              dots: false,
              useTransform: true,
              speed: 400,
              cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
            });
          }

          if (productSlider.length > 0 && !productSlider.hasClass('slick-initialized')) {
            $(context).find('.products-slider .view-content').slick({
              slidesToShow: 6,
              slidesToScroll: 1,
              arrows: true,
              fade: false,
              adaptiveHeight: false,
              infinite: true,
              prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
              nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
              dots: false,
              useTransform: true,
              speed: 400,
              cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
            });
          }
        }

        $(context).find('.paragraph--type--brands .field--name-field-brand').slick({
          slidesToShow: 6,
          slidesToScroll: 1,
          arrows: false,
          fade: false,
          adaptiveHeight: false,
          infinite: true,
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
          dots: false,
          autoplay: true,
          useTransform: true,
          speed: 400,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
          responsive: [
            {
              breakpoint: 992,
              settings: {
                slidesToShow: 3,
                slidesToScroll: 1,
              }
            },
            {
              breakpoint: 768,
              settings: {
                slidesToShow: 1,
                slidesToScroll: 1,
              },
            },]
        });

        $(context).find('.commerce-order-item-pado-add-to-cart-form .form-wrapper .form-checkboxes').slick({
          slidesToShow: 5,
          slidesToScroll: 1,
          arrows: true,
          prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
          nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
          fade: false,
          adaptiveHeight: false,
          dots: false,
          useTransform: true,
          speed: 400,
          cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
          responsive: [
            {
              breakpoint: 992,
              settings: {
                slidesToShow: 1,
                slidesToScroll: 1,
              }
            },
            {
              breakpoint: 768,
              settings: {
                slidesToShow: 1,
                slidesToScroll: 1,
              },
            },]
        });

        if (screen.width < 400) {
          if (productSlider.length > 0 && !productSlider.hasClass('slick-initialized')) {
            $(context).find('.products-slider .view-content').slick({
              slidesToShow: 1,
              slidesToScroll: 1,
              arrows: true,
              fade: false,
              adaptiveHeight: false,
              infinite: true,
              prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
              nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
              dots: false,
              useTransform: true,
              speed: 400,
              cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
            });
          }
        }

        if (screen.width < 768) {
          $(context).find('.view-gallery .row').slick({
            slidesToShow: 1,
            slidesToScroll: 1,
            arrows: false,
            prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
            nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
            dots: true,
            speed: 400,
            infinite: false,
            useTransform: true,
            variableWidth: false,
            fade: true,
            cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
          });

          if (paragraphSlider.length > 0 && !paragraphSlider.hasClass('slick-initialized')) {
            paragraphSlider.slick({
              slidesToShow: 2,
              slidesToScroll: 2,
              arrows: true,
              fade: false,
              adaptiveHeight: false,
              infinite: true,
              prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
              nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
              dots: false,
              useTransform: true,
              speed: 400,
              cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
            });
          }

          if (productSlider.length > 0 && !productSlider.hasClass('slick-initialized')) {
            $(context).find('.products-slider .view-content').slick({
              slidesToShow: 2,
              slidesToScroll: 1,
              arrows: true,
              fade: false,
              adaptiveHeight: false,
              infinite: true,
              prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
              nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
              dots: false,
              useTransform: true,
              speed: 400,
              cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
            });
          }
        }
        if (screen.width < 992) {
          $('.view-collections > .view-content > .views-row').addClass('container-fluid');
          $(context).find('.view-collections > .view-content > .views-row').slick({
            slidesToShow: 1,
            slidesToScroll: 1,
            arrows: false,
            fade: false,
            adaptiveHeight: false,
            infinite: true,
            dots: true,
            useTransform: true,
            speed: 400,
            cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
          });

          if (paragraphSlider.length > 0 && !paragraphSlider.hasClass('slick-initialized')) {
            paragraphSlider.slick({
              slidesToShow: 3,
              slidesToScroll: 1,
              arrows: true,
              fade: false,
              adaptiveHeight: false,
              infinite: true,
              prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
              nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
              dots: false,
              useTransform: true,
              speed: 400,
              cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
            });
          }

          if (productSlider.length > 0 && !productSlider.hasClass('slick-initialized')) {
            $(context).find('.products-slider .view-content').slick({
              slidesToShow: 3,
              slidesToScroll: 1,
              arrows: true,
              fade: false,
              adaptiveHeight: false,
              infinite: true,
              prevArrow: '<div class="prev-arrow arrow-slider"><span>‹</span></div>',
              nextArrow: '<div class="next-arrow arrow-slider"><span>›</span></div>',
              dots: false,
              useTransform: true,
              speed: 400,
              cssEase: 'cubic-bezier(0.77, 0, 0.18, 1)',
            });
          }
        }
      });
    }
  };
})(jQuery, Drupal);
