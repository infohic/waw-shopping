<?php

namespace Drupal\maison_fixes\Services;

use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use DateTime;
use DateTimeZone;
use Drupal\search_api\Entity\Index;

class PromotionChecker {

  /**
  * Checking, if promotion is active.
  *
  * @param ProductVariationInterface $variation
  *   Product variation.
  *
  * @return bool
  *   TRUE, if promotion is active, FALSE - if promotion is over.
  */
  public function isPromotionActive(ProductVariationInterface $variation): bool {
    $current_date = new DateTime('now', new DateTimeZone('UTC'));

    if ($variation->hasField('pstadat') && isset($variation->get('pstadat')->value)) {
      $promo_start = $variation->get('pstadat')->value;
      $promo_start_date = $promo_start ? new DateTime($promo_start, new DateTimeZone('UTC')) : null;
    }
    if ($variation->hasField('field_promo_end_date') && isset($variation->get('field_promo_end_date')->value)) {
      $promo_end = $variation->get('field_promo_end_date')->value;
      $promo_end_date = $promo_end ? new DateTime($promo_end, new DateTimeZone('UTC')) : null;
    }

    //Checking if current date is between start and end dates
    if (isset($promo_start_date)) {
      if ($promo_start_date && $current_date < $promo_start_date) {
        return FALSE;
      }
    }
    if (isset($promo_end_date)) {
      if ($promo_end_date && $current_date > $promo_end_date) {
        return FALSE;
      }
    }

    return TRUE;
  }

  /**
  * Update price field, if promotion is over.
  *
  * @param ProductVariationInterface $variation
  *   Product variation.
  */
  public function updateVariationPrice(ProductVariationInterface $variation): void {
    if (!$this->isPromotionActive($variation)) {
      // Promotion set null.
      $variation->set('field_discount_amount', NULL);
      $variation->set('onsale', NULL);

      // Reindex the product variation.
      $index = Index::load('products');
      if ($index) {
        $update_data = [$variation->id() => TRUE];
        $index->trackItemsUpdated(TRUE, $update_data);
      }

      // Return original price.
      if ($variation->hasField('field_price_original')) {
        $original_price = $variation->get('field_price_original')->first()->toPrice();
        $variation->set('price', $original_price);
        $variation->save();
      }
      $variation->save();
    }
  }
}
