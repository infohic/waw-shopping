<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\commerce_promotion\Entity\Promotion;
use Drupal\commerce_wishlist\Entity\Wishlist;
use Drupal\commerce_wishlist\Entity\WishlistItem;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class WishlistItemDataBuilder extends DataBuilder
{

  public function __construct(WishlistItem $wishlistItem)
  {
    parent::__construct();

    $variation = $wishlistItem->getPurchasableEntity();

    $this->data = [
      'variationId' => $variation->id(),
      'title' => $variation->getTitle(),
      'sku' => $variation->getSku(),
      'stock' => $variation->field_stock_status->value,
      'image' => $variation->getImageUrl(),
    ];
  }

}
