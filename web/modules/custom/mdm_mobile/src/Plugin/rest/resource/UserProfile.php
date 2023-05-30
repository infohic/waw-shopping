<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;
use Drupal\user\Entity\User;
use Drupal\user\Plugin\views\argument_default\CurrentUser;

/**
 * Provides a resource to search products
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
    $data = [];

    $user = User::load(\Drupal::currentUser()->id());

    $orders = \Drupal::entityTypeManager()
      ->getStorage('commerce_order')
      ->loadByProperties(['uid' => $user->id()]);

    $response = [
      'status' => 200,
      'type' => 'User profile',
      'message' => t('Success'),
      'data' => $user,
    ];

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
