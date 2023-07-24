<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Product;

use Drupal;
use Drupal\node\Entity\Node;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a frontpage featured products block.
 *
 * @RestResource(
 *   id = "featured_products_resource",
 *   label = @Translation("Frontpage featured products"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/featured-products"
 *   }
 * )
 */
class FeaturedProducts extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
   $node = Node::load(1);
   $featured_products = $node->field_featured_products->getString();
   $data = explode(', ', $featured_products);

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
