<?php

namespace Drupal\mdm_shop\Plugin\Commerce\Condition;

use Drupal\commerce\Plugin\Commerce\Condition\ConditionBase;
use Drupal\commerce\Plugin\Commerce\Condition\ParentEntityAwareInterface;
use Drupal\commerce\Plugin\Commerce\Condition\ParentEntityAwareTrait;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides the product brand condition.
 *
 *
 * @CommerceCondition(
 *   id = "order_item_brand",
 *   label = @Translation("Product variation brand"),
 *   category = @Translation("Products"),
 *   entity_type = "commerce_order_item",
 *   weight = -10,
 * )
 */
class BrandReferenceCondition extends ConditionBase implements ParentEntityAwareInterface {

  use ParentEntityAwareTrait;

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
        'brand' => null,
      ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);

    $form['brand'] = [
      '#type' => 'select',
      '#title' => t('Brand'),
      '#options' => $this->getBrands(),
      '#default_value' => $this->configuration['brand'],
      '#required' => TRUE,
      '#multiple' => TRUE,
      '#size' => 8,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);

    $values = $form_state->getValue($form['#parents']);
    $this->configuration['brand'] = $values['brand'];
  }

  /**
   * {@inheritdoc}
   */
  public function evaluate(EntityInterface $entity)
  {
    $this->assertEntity($entity);
    /** @var \Drupal\commerce_order\Entity\OrderItemInterface $order */
    $order_item = $entity;
    /** @var \Drupal\commerce_product\Entity\ProductVariationInterface $purchased_entity */
    $purchased_entity = $order_item->getPurchasedEntity();
    if (!$purchased_entity || $purchased_entity->getEntityTypeId() != 'commerce_product_variation'
      || !$purchased_entity->hasField('field_brand')) {
      return FALSE;
    }
    $brand = $purchased_entity->get('field_brand');
    $value = $brand->getString();

    foreach ($this->configuration['brand'] as $reference) {
      if ($value == $reference) {
        return $reference;
      }
    }
    return $value == $reference;
  }

  /**
   * Gets the comparison operators.
   *
   * @return array
   *   The comparison operators.
   */
  protected function getBrands() {
    $values = [];
    $vocabulary = \Drupal::entityTypeManager()->getStorage('taxonomy_vocabulary')->load('brands');

    if ($vocabulary) {
      $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
      $terms = $term_storage->loadTree($vocabulary->id());

      foreach ($terms as $term) {
        $values[$term->tid] = $term->name;
      }
      asort($values);
    }
    return $values;
  }

}
