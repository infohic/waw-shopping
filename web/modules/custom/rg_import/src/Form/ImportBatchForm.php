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


    'rgp_pet_accessories_field_storage',
    'rgp_pet_accessories_field_instance',
    'rgp_pet_accessories_field_form_mode',
    'rgp_pet_accessories_default_view',
    'rgp_pet_accessories_sku',
    'rgp_pet_accessories_page',

    'rgp_pet_food_field_storage',
    'rgp_pet_food_field_instance',
    'rgp_pet_food_field_form_mode',
    'rgp_pet_food_default_view',
    'rgp_pet_food_sku',
    'rgp_pet_food_page',

    'rgp_pet_hygiene_field_storage',
    'rgp_pet_hygiene_field_instance',
    'rgp_pet_hygiene_field_form_mode',
    'rgp_pet_hygiene_default_view',
    'rgp_pet_hygiene_sku',
    'rgp_pet_hygiene_page',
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
