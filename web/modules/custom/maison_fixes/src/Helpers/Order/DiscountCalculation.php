<?php

namespace Drupal\maison_fixes\Helpers\Order;

class DiscountCalculation {
  public static function calculate($order_item, $quantity) {
    $purchased_entity = $order_item->getPurchasedEntity();
      if (!$purchased_entity) {
        return null;
      }
  
    if ($purchased_entity->hasField('onsale') && !$purchased_entity->get('onsale')->isEmpty()) {
    $onsale_value = $purchased_entity->get('onsale')->getValue()[0]['value'] ?? null;
      if ($onsale_value !== null && $onsale_value !== 'No') {
        if ($order_item->getUnitPrice()) {
          $unit_price = $order_item->getUnitPrice();
          if (isset($unit_price)) {
            $unit_price_number = $unit_price->getNumber();
          }
        }
        if (isset($purchased_entity->get('field_final_price')->getValue()[0]["number"], $unit_price_number)) {
          $discount_amount = ($purchased_entity->get('field_final_price')->getValue()[0]["number"] - $unit_price_number)*$quantity;
          $discount_amount = round($discount_amount, 2);
          if ($discount_amount < 1) {
            $discount_amount = null;
          }
        }
      }
    }
    return $discount_amount ?? null;
  }
}
