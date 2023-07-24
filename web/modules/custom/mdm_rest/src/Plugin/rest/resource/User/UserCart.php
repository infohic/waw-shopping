<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\User;

use Drupal\mdm_rest\Helpers\DataBuilder\User\CartDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
/**
 * Provides a resource for profile current cart
 *
 * @RestResource(
 *   id = "user_cart_resource",
 *   label = @Translation("User cart"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/cart"
 *   }
 * )
 */
class UserCart extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $response = [
      'status' => 200,
      'type' => 'User cart',
      'message' => t('Success'),
      'data' => CartDataBuilder::create()->getData(),
    ];

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
