<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal\commerce_promotion\Entity\Promotion;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class PromotionDataBuilder extends DataBuilder {

  public function __construct(Promotion $promotion)
  {
    parent::__construct();

    $this->data = [
      'name' => $promotion->getName(),
      'description' => $promotion->getDescription()
    ];
  }

}
