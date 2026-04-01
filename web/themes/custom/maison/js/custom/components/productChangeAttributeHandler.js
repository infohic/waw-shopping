(function ($, Drupal) {

    Drupal.behaviors.handleAjaxGallery = {
      attach: function (context, settings) {
        $(document).ajaxComplete(function (event, xhr, settings) {
          $('.gallery-slider .field--name-field-gallery').each(function (index, block) {
            const $block = $(block);
            if (!$block.hasClass('processed-gallery')) {
              $block.addClass('processed-gallery');
              const $items = $block.find('.field__item');
              if ($items.length > 0) {
                $items.each(function (itemIndex, item) {
                  if (itemIndex !== index) {
                    $(item).remove();
                  }
                });
              }
            }
          });
  
  
          $('.gallery-main-image .field--name-field-gallery').each(function (index, block) {
            const $block = $(block);
            if (!$block.hasClass('processed-gallery')) {
              $block.addClass('processed-gallery');
              const $items = $block.find('.field__item');
              if ($items.length > 0) {
                $items.each(function (itemIndex, item) {
                  if (itemIndex !== index) {
                    $(item).remove();
                  }
                });
              }
            }
          });
        });
      },
    };
  })(jQuery, Drupal);
  