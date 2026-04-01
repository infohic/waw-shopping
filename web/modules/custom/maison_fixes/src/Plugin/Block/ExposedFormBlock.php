<?php

namespace Drupal\maison_fixes\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\views\Views;

/**
 * Provides a block to render an exposed form.
 *
 * @Block(
 *   id = "exposed_form_custom_block",
 *   admin_label = @Translation("Exposed Form Block"),
 * )
 */
class ExposedFormBlock extends BlockBase {
  /**
   * {@inheritdoc}
   */
  public function build() {
    // Load the view with the machine name 'shop'.
    $view = Views::getView('shop');
  
    if ($view) {
      // Set the display to 'page_1'. Adjust as needed for your setup.
      $view->setDisplay('page_1');
      $view->initHandlers();
  
      // Check if the display has an exposed form.
      if ($view->display_handler->getOption('exposed_form')) {
        // Render the exposed form.
        $form = $view->display_handler->getPlugin('exposed_form');
        if ($form) {
          return [
            '#type' => 'container',
            '#attributes' => ['id' => 'custom-exposed-form-container'],
            'form' => $form->renderExposedForm(TRUE),
            '#attached' => [
                'library' => ['maison_fixes/exposed_form_autosubmit'],
                'drupalSettings' => [
                  'maison_fixes' => ['autoSubmit' => TRUE], // Custom setting for JavaScript
                ],
              ],

            '#cache' => ['max-age' => 0], // Disable caching.
          ];
        }
      }
    }
  
    // Fallback if the form or view isn't available.
    return [
      '#markup' => $this->t('Exposed form could not be loaded.'),
      '#cache' => ['max-age' => 0], // Disable caching to ensure form visibility.
    ];
  }
  
}
