<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal\commerce_shipping\Entity\Shipment;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\User\AddressBookDataBuilder;
use Drupal\mdm_rest\Helpers\UserHelper;

class ShippingInfoDataBuilder extends DataBuilder
{

  public function __construct(Shipment $shipment, $showFullInfo = false)
  {
    parent::__construct();

    if ($shipment->shipping_method) {
      $shippingMethod = $shipment->shipping_method->entity;
    }

    if (!$showFullInfo) {
      $profiles = UserHelper::findProfilesByShippingProps($shipment);
      if ($profiles) {
        $profileId = reset($profiles)->id();
      }

      $this->data = [
        'addressBookId' => $profileId ?? null,
        'method' => $shippingMethod ? ShippingMethodDataBuilder::create($shippingMethod)->getData() : null,
      ];
    } else {
      if ($shipment->getShippingProfile()) {
//        $shippingAddress = $shipment->getShippingProfile()->address->getValue()[0];
//        $phoneNumber = $shipment->getShippingProfile()->get('field_phone')->value;

        $this->data = [
          'addressInfo' => AddressBookDataBuilder::create($shipment->getShippingProfile())->getData(),
          'method' => $shippingMethod ? ShippingMethodDataBuilder::create($shippingMethod)->getData() : null,
        ];
      }
    }
  }

}
