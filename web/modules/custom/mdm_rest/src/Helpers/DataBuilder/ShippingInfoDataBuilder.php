<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_shipping\Entity\Shipment;
use Drupal\commerce_shipping\Entity\ShippingMethod;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\profile\Entity\Profile;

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

    $profiles = \Drupal::entityTypeManager()->getStorage('profile')->loadByProperties([
      'address' => $shippingAddress,
      'field_phone' => $phoneNumber
    ]);
    if($profiles) {
      $id = reset($profiles)->id();
    }

    $this->data = [
      'addressBookId' => $id ?? null,
      'method' => ShippingMethodDataBuilder::create($shippingMethod)->getData(),
    ];
  }

}
