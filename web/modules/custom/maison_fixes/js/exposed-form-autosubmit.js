(jQuery, Drupal, drupalSettings);
  (function ($, Drupal, drupalSettings) {
    Drupal.behaviors.exposedFormAutoSubmit = {
      attach: function (context, settings) {
        if (drupalSettings.maison_fixes && drupalSettings.maison_fixes.autoSubmit) {
            $(once('auto-submit', '.views-exposed-form', context)).each(function () {
            var $form = $(this);
  
            setTimeout(function () {
              var $firstInput = $form.find('select, input').first();
  
              if ($firstInput.length) {
                $firstInput.trigger('change');
              } else {
                console.log('❌ No valid input found to trigger change.');
              }
            }, 1500); // Increased delay to ensure AJAX is initialized
          });
        }
      }
    };
  })(jQuery, Drupal, drupalSettings);
  