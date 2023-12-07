<?php

namespace Drupal\mdm_shop\Plugin\Commerce\Condition;

use Drupal\commerce\Plugin\Commerce\Condition\ConditionBase;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\Core\Entity\EntityInterface;

/**
 * Provides the 'Same Order Items Price' condition for orders.
 *
 * @CommerceCondition(
 *   id = "same_order_items_price",
 *   label = @Translation("Same Order Items Price"),
 *   display_label = @Translation("Products have the same price"),
 *   category = @Translation("Order"),
 *   entity_type = "commerce_order",
 *   applies_to = {"commerce_order"}
 * )
 */
class SameOrderItemsPrice extends ConditionBase {

  /**
   * {@inheritdoc}
   */
  public function evaluate(EntityInterface $entity) {
    if (!$entity instanceof OrderInterface) {
      return FALSE;
    }

    $products = $entity->getItems();

    // Logic to check if product prices are the same.
    $firstPrice = null;
    foreach ($products as $product) {
      $price = $product->getUnitPrice();
      if ($firstPrice === null) {
        $firstPrice = $price;
      } else {
        if ($price->getNumber() !== $firstPrice->getNumber()) {
          return FALSE;
        }
      }
    }

    return TRUE;
  }

}
