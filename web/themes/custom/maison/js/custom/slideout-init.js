jQuery(document).ready(function($) {
  var slideout = new Slideout({
    'panel':document.querySelector('.page-container'),
    'menu': document.querySelector('.slideout'),
    'padding': 1,
    'tolerance': 70,
    'side': drupalSettings.maison.slideoutInit.slideoutSide,
    'touch': drupalSettings.maison.slideoutInit.slideoutTouchSwipe
  });

  $('.slideout-toggle').fadeIn('fast');

  // Toggle button
  document.querySelector('.burger-icon').addEventListener('click', function() {
    slideout.toggle();
    var topValue = $('.top-header').height();
    var topValueToolbar = $('body').css('padding-top');
    $(".slideout-menu").css("top", topValue);
    $(".slideout-menu").css("padding-top", topValueToolbar);
  });
  slideout.on('beforeopen', function() {
    document.querySelector('.slideout-toggle--fixed').classList.add('js-slideout-toggle--fixed-open');
    document.querySelector('.slideout-outside-block').classList.add('slideout-open');
    $(".slideout .sf-accordion").addClass("sf-expanded").removeClass("sf-hidden");
  });
  slideout.on('beforeclose', function() {
    document.querySelector('.slideout-toggle--fixed').classList.remove('js-slideout-toggle--fixed-open');
    document.querySelector('.slideout-outside-block').classList.remove('slideout-open');
  });

  // Close cart on overlay click
  $(document).on('click', '.overlay-slideout', function() {
    document.querySelectorAll('.js-slideout-toggle--fixed-open').forEach(function(element) {
      element.classList.remove('js-slideout-toggle--fixed-open');
    });
    $(".burger-icon").removeClass("open");
    document.querySelectorAll('.slideout-open').forEach(function(element) {
      element.classList.remove('slideout-open');
    });
    slideout.toggle();
    var panel = document.querySelector('.page-container');
    if (panel) {
      panel.style.transform = '';
    }
  });
});
