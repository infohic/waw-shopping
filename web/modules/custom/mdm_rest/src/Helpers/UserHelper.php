<?php

namespace Drupal\mdm_rest\Helpers;

use Drupal\profile\ProfileStorage;

class UserHelper
{

  public static function findProfilesByShippingProps($shipment)
  {
    if ($shipment && $shipment->getShippingProfile()) {
      $shippingAddress = $shipment->getShippingProfile()->address->getValue()[0];
      $phoneNumber = $shipment->getShippingProfile()->get('field_phone')->value;
    }

    if ($shippingAddress) {
      $props['address'] = $shippingAddress;

      if ($phoneNumber) {
        $props['field_phone'] = $phoneNumber;
      }

      /** @var ProfileStorage $profileStorage */
      $profileStorage = \Drupal::entityTypeManager()->getStorage('profile');

      $profiles = $profileStorage->loadByProperties($props);

      return $profiles;
    }
    else {
      return null;
    }
  }
}
