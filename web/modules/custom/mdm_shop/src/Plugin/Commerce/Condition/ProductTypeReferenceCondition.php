<?php

namespace Drupal\mdm_shop\Plugin\Commerce\Condition;

use Drupal\commerce\Plugin\Commerce\Condition\ConditionBase;
use Drupal\commerce\Plugin\Commerce\Condition\ParentEntityAwareInterface;
use Drupal\commerce\Plugin\Commerce\Condition\ParentEntityAwareTrait;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides the product type reference condition.
 *
 *
 * @CommerceCondition(
 *   id = "order_item_product_reference",
 *   label = @Translation("Product type reference"),
 *   category = @Translation("Products"),
 *   entity_type = "commerce_order_item",
 *   weight = -11,
 * )
 */
class ProductTypeReferenceCondition extends ConditionBase implements ParentEntityAwareInterface {

  use ParentEntityAwareTrait;

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
        'product_reference' => null,
      ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);

    $form['product_reference'] = [
      '#type' => 'select',
      '#title' => t('Product type reference'),
      '#options' => $this->getTypeReference(),
      '#default_value' => $this->configuration['product_reference'],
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
    $this->configuration['product_reference'] = $values['product_reference'];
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
      || !$purchased_entity->hasField('typofpro')) {
      return FALSE;
    }
    $type = $purchased_entity->get('typofpro');
    $value = $type->getString();

    foreach ($this->configuration['product_reference'] as $reference) {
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
  protected function getTypeReference() {
    $values = [];
    $variations = ProductVariation::loadMultiple();

    foreach ($variations as $variation) {
      $type = $variation->get('typofpro');
      $values[$type->getString()] = $type->getString();
    }

    asort($values);

    return $values;
  }

}
