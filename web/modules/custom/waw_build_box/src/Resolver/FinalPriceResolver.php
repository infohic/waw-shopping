<?php

namespace Drupal\waw_build_box\Resolver;

use Drupal\commerce\Context;
use Drupal\commerce\PurchasableEntityInterface;
use Drupal\commerce_price\Price;
use Drupal\commerce_price\Resolver\PriceResolverInterface;

/**
 * Resolves the price for gift-box items using field_final_price.
 *
 * Commerce calls every tagged price_resolver service during
 * order recalculation (OrderRefresh). Without this, the order's subtotal and
 * total are calculated from the default catalogue unit_price — not from
 * field_final_price — so the cart block and checkout totals diverge from the
 * prices shown in the Build Box wizard.
 *
 * Priority 100 means this resolver runs before the default Commerce resolvers
 * (priority -100). Returning NULL falls through to the next resolver.
 */
class FinalPriceResolver implements PriceResolverInterface {

  /**
   * {@inheritdoc}
   */
  public function resolve(PurchasableEntityInterface $entity, $quantity, Context $context): ?Price {
    if (
      !$entity->hasField('field_final_price') ||
      $entity->get('field_final_price')->isEmpty()
    ) {
      return NULL;
    }

    $price_item = $entity->get('field_final_price')->first();
    if (!$price_item) {
      return NULL;
    }

    try {
      return new Price(
        $price_item->get('number')->getValue(),
        $price_item->get('currency_code')->getValue()
      );
    }
    catch (\Exception $e) {
      return NULL;
    }
  }

}
