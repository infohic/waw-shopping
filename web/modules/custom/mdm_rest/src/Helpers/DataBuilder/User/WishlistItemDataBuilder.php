<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\User;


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
