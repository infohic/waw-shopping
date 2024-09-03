<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\User;

use Drupal\mdm_rest\Helpers\DataBuilder\User\UserDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "user_delete",
 *   label = @Translation("User Delete"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/delete-user"
 *   }
 * )
 */
class UserDelete extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $user = User::load(\Drupal::currentUser()->id());

    $orders = \Drupal::entityTypeManager()
      ->getStorage('commerce_order')
      ->loadByProperties(['uid' => $user->id()]);

    foreach ($orders as $order) {
      $order->set('uid', 0);
      $order->save();
    }

    $user->block();
    $user->delete();

    return new JsonResponse([
      'status' => 200,
      'type' => 'User Delete',
      'message' => t("User deleted"),
      'data' => UserDataBuilder::create($user)->getData(),
    ], 200);
  }
}
