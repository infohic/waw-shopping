<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\commerce_promotion\Entity\Promotion;
use Drupal\commerce_wishlist\Entity\Wishlist;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class WishlistDataBuilder extends DataBuilder {

  public function __construct(Wishlist $wishlist)
  {
    parent::__construct();

    $this->data = [
      'id' => $wishlist->id(),
      'code' => $wishlist->getCode(),
      ];
  }

}
