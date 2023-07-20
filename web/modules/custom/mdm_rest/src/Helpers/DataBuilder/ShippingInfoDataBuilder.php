<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_shipping\Entity\Shipment;
use Drupal\commerce_shipping\Entity\ShippingMethod;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\UserHelper;
use Drupal\profile\Entity\Profile;

class ShippingInfoDataBuilder extends DataBuilder
{

  public function __construct(Shipment $shipment)
  {
    parent::__construct();

    if ($shipment->shipping_method) {
      $shippingMethod = $shipment->shipping_method->entity;
    }

    $profiles = UserHelper::findProfilesByShippingProps($shipment);
    if($profiles) {
      $profileId = reset($profiles)->id();
    }

    $this->data = [
      'addressBookId' => $profileId ?? null,
      'method' => $shippingMethod?ShippingMethodDataBuilder::create($shippingMethod)->getData():null,
    ];
  }

}
