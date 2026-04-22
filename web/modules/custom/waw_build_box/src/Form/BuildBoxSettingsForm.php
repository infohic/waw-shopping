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
    $autoGiftVariationIds = [];

    foreach ($this->entityTypeManager->getStorage('commerce_product_variation')->loadMultiple() as $variation) {
      $label = $variation->label() . ' [' . $variation->getSku() . ']';

      if ($variation->bundle() === 'gift_box') {
        $boxVariationOptions[$variation->id()] = $label;
      }
      else {
        // Auto-detect via field_enable_as_gift boolean field
        if ($variation->hasField('field_enable_as_gift') && !$variation->get('field_enable_as_gift')->isEmpty() && (bool) $variation->get('field_enable_as_gift')->value === TRUE) {
          $itemVariationOptions[$variation->id()] = $label . ' 🎁';
          $autoGiftVariationIds[] = $variation->id();
        }
        elseif ($variation->hasField('field_category') && !$variation->get('field_category')->isEmpty()) {
          // Fallback: also include variations with Gift Item category
          foreach ($variation->get('field_category')->referencedEntities() as $term) {
            if ($term->label() === 'Gift Item') {
              $itemVariationOptions[$variation->id()] = $label;
              break;
            }
          }
        }
      }
    }

    // Merge saved config IDs with auto-detected gift IDs so newly enabled
    // variations appear pre-checked without requiring manual admin action.
    $savedItemIds = $config->get('item_variation_ids') ?: [];
    $defaultItemIds = array_values(array_unique(array_merge($savedItemIds, $autoGiftVariationIds)));

    // Pre-select all box variations by default if nothing has been saved yet.
    // Pre-select all box variations when:
    //   - Config key was never saved (NULL = fresh install), OR
    //   - Config was saved as empty [] (e.g. first save before any box was checked).
    // Once the admin explicitly checks/unchecks and saves, their selection is stored
    // as a non-empty array and respected on all subsequent loads.
    $savedBoxIds = $config->get('box_variation_ids');
    $defaultBoxIds = empty($savedBoxIds) ? array_keys($boxVariationOptions) : $savedBoxIds;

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
    $form['currency'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Currency'),
      '#default_value' => $config->get('currency') ?? '$',
      '#required' => TRUE,
    ];

    $form['delivery_section'] = [
      '#type' => 'details',
      '#title' => $this->t('Delivery settings'),
      '#open' => TRUE,
    ];
    $saved_slots = $config->get('delivery_slots') ?: [];
    $form['delivery_section']['delivery_lead_days'] = [
      '#type' => 'select',
      '#title' => $this->t('Earliest delivery'),
      '#options' => [
        1 => $this->t('Next day (1 day from today)'),
        2 => $this->t('2 days from today'),
        3 => $this->t('3 days from today'),
      ],
      '#default_value' => $config->get('delivery_lead_days') ?? 1,
      '#description' => $this->t('Minimum number of days from today the customer can select as delivery date.'),
      '#required' => TRUE,
    ];
    $form['delivery_section']['delivery_slots'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Delivery time slots'),
      '#default_value' => implode("\n", $saved_slots),
      '#description' => $this->t('Enter one time slot per line e.g. 10AM – 1PM. These appear as buttons on the delivery step.'),
      '#rows' => 6,
      '#required' => TRUE,
    ];
        $form['box_variation_ids'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Box product variations'),
      '#options' => $boxVariationOptions,
      '#default_value' => $defaultBoxIds,
      '#description' => $this->t('Only variations from the <code>gift_box</code> variation type are listed. All are pre-selected by default.'),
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
      '#default_value' => $defaultItemIds,
      '#description' => $this->t('Variations with <code>field_enable_as_gift</code> checked are automatically pre-selected (marked 🎁). You can still manually check/uncheck any variation here.'),
    ];
    if (empty($itemVariationOptions)) {
      $form['item_variation_ids_help'] = [
        '#type' => 'markup',
        '#markup' => '<div class="messages messages--warning">' . $this->t('No gift item variations found. Either enable the <code>field_enable_as_gift</code> checkbox on a product variation, or assign a <em>Gift Item</em> category term to a variation.') . '</div>',
      ];
    }
    if (!empty($autoGiftVariationIds)) {
      $form['item_variation_ids_auto_notice'] = [
        '#type' => 'markup',
        '#markup' => '<div class="messages messages--status">' . $this->t('@count variation(s) automatically pre-selected because <code>field_enable_as_gift</code> is checked on them (marked 🎁).', ['@count' => count($autoGiftVariationIds)]) . '</div>',
        '#weight' => $form['item_variation_ids']['#weight'] ?? 0,
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $cleanIds = static fn(array $values): array => array_values(array_filter($values, fn($value) => !empty($value)));
    $this->configFactory->getEditable('waw_build_box.settings')
      ->set('store_id', $form_state->getValue('store_id'))
      ->set('order_type', $form_state->getValue('order_type'))
      ->set('currency', $form_state->getValue('currency'))
      ->set('box_variation_ids', $cleanIds($form_state->getValue('box_variation_ids')))
      ->set('item_variation_ids', $cleanIds($form_state->getValue('item_variation_ids')))
      ->set('delivery_lead_days', (int) $form_state->getValue('delivery_lead_days'))
      ->set('delivery_slots', array_values(array_filter(array_map('trim', explode("\n", $form_state->getValue('delivery_slots'))))))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
