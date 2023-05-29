<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides a resource to search products
 *
 * @RestResource(
 *   id = "product_search_resource",
 *   label = @Translation("List search products"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/products/search"
 *   }
 * )
 */
class ListProductSearch extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $data = [];

    $search_word = \Drupal::request()->get('word');

    $query = \Drupal::entityQuery('commerce_product_variation')
      ->condition('title', $search_word, 'CONTAINS')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->accessCheck(false);

    $variation_ids = $query->execute();

    foreach ($variation_ids as $variation_id) {
      $data[] = ProductVariation::load($variation_id)->getProductId();
      $data = array_unique($data);
    }

    $response = [
      'status' => 200,
      'type' => 'Search result',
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
