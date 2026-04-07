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
    'rgp_collections',
    'rgp_color',

//
//    'rgp_haircare_field_storage',
//    'rgp_haircare_field_instance',
//    'rgp_haircare_field_form_mode',
//    'rgp_haircare_default_view',
    'rgp_haircare_sku',
    'rgp_haircare_page',

//    'rgp_makeup_field_storage',
//    'rgp_makeup_field_instance',
//    'rgp_makeup_field_form_mode',
//    'rgp_makeup_default_view',
    'rgp_makeup_sku',
    'rgp_makeup_page',

//    'rgp_skincare_field_storage',
//    'rgp_skincare_field_instance',
//    'rgp_skincare_field_form_mode',
//    'rgp_skincare_default_view',
    'rgp_skincare_sku',
    'rgp_skincare_page',

//    'rgp_fragrances_field_storage',
//    'rgp_fragrances_field_instance',
//    'rgp_fragrances_field_form_mode',
//    'rgp_fragrances_default_view',
    'rgp_fragrances_sku',
    'rgp_fragrances_page',

//    'rgp_electronics_field_storage',
//    'rgp_electronics_field_instance',
//    'rgp_electronics_field_form_mode',
//    'rgp_electronics_default_view',
    'rgp_electronics_sku',
    'rgp_electronics_page',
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

    $form['update_akeneo_fields'] = [
      '#markup' => '<a href="http://akeneo.hicmedia.com/customapi/scripts/import-lists.php" target="_blank">Update Akeneo fields</a>',
    ];

    $form['migrations_to_execute'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Migrations'),
      '#options' => array_combine(self::MIGRATIONS, self::MIGRATIONS),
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
