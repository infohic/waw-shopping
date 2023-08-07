<?php

namespace Drupal\mdm_rest\Helpers;

use Drupal\profile\ProfileStorage;
use Drupal\user\Entity\User;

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
    } else {
      return null;
    }
  }

  public static function getDataLogin(User $user): array
  {
    $csrfToken = \Drupal::csrfToken()->get('rest');
    $logoutRoute = \Drupal::service('router.route_provider')->getRouteByName('user.logout.http');
    $logoutPath = ltrim($logoutRoute->getPath(), '/');
    $logoutToken = \Drupal::csrfToken()->get($logoutPath);

    return [
      'current_user' => [
        'uid' => $user->id(),
        'name' => $user->getAccountName()
      ],
      'csrf_token' => $csrfToken,
      'logout_loken' => $logoutToken,
    ];
  }
}
