<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_shipping\Entity\Shipment;
use Drupal\commerce_shipping\Entity\ShippingMethod;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class ShippingInfoDataBuilder extends DataBuilder {

  public function __construct(Shipment $shipment)
  {
    parent::__construct();

    if($shipment->getShippingProfile()) {
      $shippingAddress = $shipment->getShippingProfile()->address->getValue()[0];
      $phoneNumber = $shipment->getShippingProfile()->get('field_phone')->value;
    }

    if($shipment->shipping_method) {
      $shippingMethod = $shipment->shipping_method->entity;
    }

    $this->data = [
      'address' =>  $shippingAddress ?? null,
      'method' => ShippingMethodDataBuilder::create($shippingMethod)->getData(),
      'phoneNumber' => $phoneNumber ?? null,
    ];
  }

}
