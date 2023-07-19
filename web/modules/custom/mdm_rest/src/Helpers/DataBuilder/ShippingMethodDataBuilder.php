<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_shipping\Entity\ShippingMethod;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class ShippingMethodDataBuilder extends DataBuilder {

  public function __construct(ShippingMethod $shippingMethod)
  {
    parent::__construct();


    $this->data = [
      'address' => $shippingMethod->id(),
      'method' => $shippingMethod->getName(),
      'phone' => (bool)$shippingMethod->status->value
    ];
  }

}
