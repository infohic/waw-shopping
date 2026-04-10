<?php

namespace Drupal\waw_build_box\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class BuildBoxSettingsForm extends ConfigFormBase {

  public function __construct(protected EntityTypeManagerInterface $entityTypeManager) {}

  public static function create(ContainerInterface $container): self {
    return new static($container->get('entity_type.manager'));
  }

  protected function getEditableConfigNames(): array {
    return ['waw_build_box.settings'];
  }

  public function getFormId(): string {
    return 'waw_build_box_settings_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('waw_build_box.settings');

    $storeOptions = [];
    foreach ($this->entityTypeManager->getStorage('commerce_store')->loadMultiple() as $store) {
      $storeOptions[$store->id()] = $store->label();
    }

    $boxVariationOptions = [];
    $itemVariationOptions = [];

    foreach ($this->entityTypeManager->getStorage('commerce_product_variation')->loadMultiple() as $variation) {
      $label = $variation->label() . ' [' . $variation->getSku() . ']';
      if ($variation->bundle() === 'gift_box') {
        $boxVariationOptions[$variation->id()] = $label;
      }
      elseif ($variation->hasField('field_category') && !$variation->get('field_category')->isEmpty()) {
        // Only include variations whose field_category contains a term
        // named exactly "Gift Item".
        foreach ($variation->get('field_category')->referencedEntities() as $term) {
          if ($term->label() === 'Gift Item') {
            $itemVariationOptions[$variation->id()] = $label;
            break;
          }
        }
      }
    }

    $form['store_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Commerce store'),
      '#options' => $storeOptions,
      '#default_value' => $config->get('store_id'),
      '#required' => TRUE,
    ];
    $form['order_type'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Order type'),
      '#default_value' => $config->get('order_type') ?: 'default',
      '#required' => TRUE,
    ];
    $form['delivery_fee'] = [
      '#type' => 'number',
      '#title' => $this->t('Default delivery fee'),
      '#default_value' => $config->get('delivery_fee') ?? 8,
      '#step' => 0.01,
      '#required' => TRUE,
    ];
    $form['currency'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Currency'),
      '#default_value' => $config->get('currency') ?? 'USD',
      '#required' => TRUE,
    ];
    $form['box_variation_ids'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Box product variations'),
      '#options' => $boxVariationOptions,
      '#default_value' => $config->get('box_variation_ids') ?: [],
      '#description' => $this->t('Only variations from the <code>gift_box</code> variation type are listed.'),
    ];
    if (empty($boxVariationOptions)) {
      $form['box_variation_ids_help'] = [
        '#type' => 'markup',
        '#markup' => '<div class="messages messages--warning">' . $this->t('No <code>gift_box</code> variations found. Create a gift_box variation type and add variations first.') . '</div>',
      ];
    }
    $form['item_variation_ids'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Gift item product variations'),
      '#options' => $itemVariationOptions,
      '#default_value' => $config->get('item_variation_ids') ?: [],
      '#description' => $this->t('Only variations whose <code>field_category</code> includes the <em>Gift Item</em> taxonomy term are listed here.'),
    ];
    if (empty($itemVariationOptions)) {
      $form['item_variation_ids_help'] = [
        '#type' => 'markup',
        '#markup' => '<div class="messages messages--warning">' . $this->t('No variations with a category assigned were found. Add a <code>field_category</code> value to your product variations first.') . '</div>',
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $cleanIds = static fn(array $values): array => array_values(array_filter($values, fn($value) => !empty($value)));
    $this->configFactory->getEditable('waw_build_box.settings')
      ->set('store_id', $form_state->getValue('store_id'))
      ->set('order_type', $form_state->getValue('order_type'))
      ->set('delivery_fee', $form_state->getValue('delivery_fee'))
      ->set('currency', $form_state->getValue('currency'))
      ->set('box_variation_ids', $cleanIds($form_state->getValue('box_variation_ids')))
      ->set('item_variation_ids', $cleanIds($form_state->getValue('item_variation_ids')))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
