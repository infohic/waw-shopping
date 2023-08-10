<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\User;

use Drupal\mdm_rest\Helpers\DataBuilder\User\UserDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\user\Entity\User;
use GuzzleHttp\Client;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "user_deactivate",
 *   label = @Translation("User Deactivate"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/deactivate-user"
 *   }
 * )
 */
class UserDeactivate extends ResourceBase
{

  /**
   * Responds to POST requests.
   */
  public function get()
  {
    $user = User::load(\Drupal::currentUser()->id());

    $user->block();

    $user->save();

    return new JsonResponse([
      'status' => 200,
      'type' => 'User Deactivate',
      'message' => t("User deactivated"),
      'data' => UserDataBuilder::create($user)->getData(),
    ], 200);
  }
}
