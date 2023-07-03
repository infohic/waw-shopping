<?php

namespace Drupal\rg_import\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;

/**
 * Class KickOffBatchForm.
 */
class ImportBatchForm extends FormBase {

  /**
   * List of migrations to be imported.
   */
  const MIGRATIONS = [
    'rgp_category',
//    'rgp_collection',
//    'rgp_fuel_type',
//    'rgp_trim',
//    'rgp_color',
//    'rgp_size',
//    'rgp_noofbowls',
//    'rgp_drainer_position',
//    'rgp_design_style',
//    'rgp_delete_sku',
//
//    'rgp_cooker_field_storage',
//    'rgp_cooker_field_instance',
//    'rgp_cooker_field_form_mode',
//    'rgp_cooker_sku',
//    'rgp_cooker_page',
//
//    'rgp_stove_field_storage',
//    'rgp_stove_field_instance',
//    'rgp_stove_field_form_mode',
//    'rgp_stove_sku',
//    'rgp_stove_page',
//
//    'rgp_cooker_usa_field_storage',
//    'rgp_cooker_usa_field_instance',
//    'rgp_cooker_usa_field_form_mode',
//    'rgp_cooker_usa_sku',
//    'rgp_cooker_usa_page',
//
//    'rgp_fridge_field_storage',
//    'rgp_fridge_field_instance',
//    'rgp_fridge_field_form_mode',
//    'rgp_fridge_sku',
//    'rgp_fridge_page',
//
//    'rgp_hood_field_storage',
//    'rgp_hood_field_instance',
//    'rgp_hood_field_form_mode',
//    'rgp_hood_sku',
//    'rgp_hood_page',
//
//    'rgp_splashback_field_storage',
//    'rgp_splashback_field_instance',
//    'rgp_splashback_field_form_mode',
//    'rgp_splashback_sku',
//    'rgp_splashback_page',
//
//    'rgp_tap_field_storage',
//    'rgp_tap_field_instance',
//    'rgp_tap_field_form_mode',
//    'rgp_tap_sku',
//    'rgp_tap_page',
//
//    'rgp_outdoors_field_storage',
//    'rgp_outdoors_field_instance',
//    'rgp_outdoors_field_form_mode',
//    'rgp_outdoors_sku',
//    'rgp_outdoors_page',
//
//    'rgp_hobs_field_storage',
//    'rgp_hobs_field_instance',
//    'rgp_hobs_field_form_mode',
//    'rgp_hobs_sku',
//    'rgp_hobs_page',
  ];

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'kick_off_batch_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => t('Execute'),
    ];

    $form['migrations_to_execute'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Migrations'),
      '#options' => array_combine(self::MIGRATIONS, self::MIGRATIONS),
    ];

    $form['synchronize_variations_with_products'] = [
      '#type' => 'link',
      '#title' => $this->t('Category'),
      '#url' => Url::fromRoute('rg_import.category_import'),
      '#attributes' => ['class' => 'button js-form-submit form-submit'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $chosen_migrations = [];
    $migrations = $form_state->getValue('migrations_to_execute');
    foreach ($migrations as $migration) {
      if ($migration !== 0) {
        $chosen_migrations[] = $migration;
      }
    }
    $batch = [
      'init_message' => t('Executing import...'),
      'operations' => [
        [
          '_awesome_batch',
          [$chosen_migrations],
        ],
      ],
      'file' => \Drupal::service('extension.list.module')->getPath('rg_import') . '/rg_import.batch.inc',
    ];
    batch_set($batch);
  }
}
