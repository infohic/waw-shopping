<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal;
use Drupal\node\Entity\Node;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a frontpage featured products block.
 *
 * @RestResource(
 *   id = "new_products_resource",
 *   label = @Translation("Frontpage new products"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/new-products"
 *   }
 * )
 */
class NewProducts extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
   $node = Node::load(1);
   $new_products = $node->field_new_products->getString();
   $data = explode(', ', $new_products);

   $response = [
      'status' => 200,
      'type' => 'Frontpage featured products',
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
