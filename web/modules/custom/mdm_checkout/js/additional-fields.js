(function ($, Drupal, once) {

  'use strict';

  Drupal.behaviors.additionalFields = {
    attach: function (context) {


      // Only run once per checkout form.
      once('additionalFieldsToggle', context).forEach(function () {
        // Find the shipping profile address widget.

        var addressWidget = document.querySelector('[data-drupal-selector="edit-shipping-information-shipping-profile"]') ||
          document.querySelector('#shipping-information'); // fallback selectors

        if (!addressWidget) {
          // Try deeper path where widget lives.
          addressWidget = document.querySelector('.profile--shipping .address-widget, .field--name-address');
        }
        if (!addressWidget) {
          return;
        }

        // Country select may be nested; search for select with name containing country_code.
        var countrySelect = addressWidget.querySelector('select[name*="[country_code]"]');
        if (!countrySelect) {
          countrySelect = addressWidget.querySelector(
            'input[data-drupal-selector="edit-shipping-information-shipping-profile-address-0-address-country-code"]'
          );
        }

        var wrapper = Array.from(document.getElementsByClassName('ksa-oman-wrapper'));

        if (!wrapper) {
          return;
        }

        function toggleByCountry() {
          var country = countrySelect?.value;
          if (country === 'SA' || country === 'OM') {
            wrapper.forEach(
              function (element) {
                element.style.display = '';
                element.classList.remove('hidden');
                element.querySelector('input').setAttribute('required', 'required');
                element.querySelector('input').setAttribute('aria-required', 'true');
                element.querySelector('.form-item__label').classList.add('js-form-required', 'form-required');
              }
            );
          } else {
            wrapper.forEach(
              function (element) {
                element.style.display = 'none';
                element.querySelector('input').removeAttribute('required');
                element.querySelector('.form-item__label').classList.remove('js-form-required', 'form-required');
              }
            );
          }
        }

        // Initial state
        toggleByCountry();

        // Watch changes. Address widget sometimes reconstructs the select via AJAX.
        if (countrySelect) {
          countrySelect.addEventListener('change', toggleByCountry);
        }

        // Observe for widget replacements (Address module may replace the select on country switch).
        var mo = new MutationObserver(function () {
          // Re-find country select if replaced.
          var newSelect = addressWidget.querySelector('select[name*="[country_code]"]');
          if (newSelect && newSelect !== countrySelect) {
            if (countrySelect) {
              countrySelect.removeEventListener('change', toggleByCountry);
            }
            countrySelect = newSelect;
            countrySelect.addEventListener('change', toggleByCountry);
            toggleByCountry();
          }
        });
        mo.observe(addressWidget, { childList: true, subtree: true });
      });

    }
  };
})(jQuery, Drupal, once);
