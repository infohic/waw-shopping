<?php

namespace Drupal\mdm_rest\Helpers;

use Drupal\Core\Database\Database;
use Drupal\profile\Entity\Profile;
use Drupal\profile\ProfileStorage;
use Drupal\user\Entity\User;

class UserHelper
{

  public static function findProfilesByShipping($shipment)
  {
    $user = User::load( \Drupal::currentUser()->id());
    $addressesProfileIds = explode(', ', $user->customer_profiles->getString());

    if ($shipment && $shipment->getShippingProfile()) {
      $shippingAddress = $shipment->getShippingProfile()->address->getValue()[0];
      $phoneNumber = $shipment->getShippingProfile()->get('field_phone')->value;
    }

    if ($shippingAddress) {
      $connection = Database::getConnection();
      $query = $connection->select('profile_revision__address', 'pra')
        ->fields('pra', ['entity_id'])
//        ->condition('pra.address_country_code', $shippingAddress['country_code'])
//        ->condition('pra.address_administrative_area', $shippingAddress['administrative_area'])
        ->condition('pra.address_locality', $shippingAddress['locality'])
//        ->condition('pra.address_dependent_locality', $shippingAddress['dependent_locality'])
        ->condition('pra.address_postal_code', $shippingAddress['postal_code'])
//        ->condition('pra.address_sorting_code', $shippingAddress['sorting_code'])
        ->condition('pra.address_address_line1', $shippingAddress['address_line1'])
        ->condition('pra.address_address_line2', $shippingAddress['address_line2'])
//        ->condition('pra.address_organization', $shippingAddress['organization'])
        ->condition('pra.address_given_name', $shippingAddress['given_name'])
//        ->condition('pra.address_additional_name', $shippingAddress['additional_name'])
        ->condition('pra.address_family_name', $shippingAddress['family_name'])
        ->condition('pra.entity_id', $addressesProfileIds, 'IN');

      $results = $query->execute()->fetchAll();

      $profiles = [];

      foreach ($results as $result){
        $profiles[] = Profile::load($result->entity_id);
      }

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
      'logout_token' => $logoutToken,
    ];
  }
}
