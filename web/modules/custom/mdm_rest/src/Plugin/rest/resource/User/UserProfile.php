<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\User;

use Drupal;
use Drupal\mdm_rest\Helpers\DataBuilder\User\UserDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;

/**
 * Provides a resource for profile information
 *
 * @RestResource(
 *   id = "user_profile_resource",
 *   label = @Translation("User profile"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/user"
 *   }
 * )
 */
class UserProfile extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $data = null;

    $user = User::load(Drupal::currentUser()->id());

    if (!$user->isAnonymous()) {
      $data = UserDataBuilder::create($user)->getData();
    }

    $response = [
      'status' => 200,
      'type' => 'User profile',
      'message' => t('Success'),
      'data' => $data,
    ];

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
