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
    $fieldBlocks = $node->field_blocks;
    foreach ($fieldBlocks as $block) {
      $blockEntity = $block->entity;
      if($blockEntity->field_name->value == 'Featured Products') {
        $featured_products = $blockEntity->field_products->getString();
        $data = explode(', ', $featured_products);
      }
    }

   $response = [
      'status' => 200,
      'type' => 'Frontpage featured products',
      'message' => t('Success'),
      'data' => $data ?? null,
    ];
   $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
