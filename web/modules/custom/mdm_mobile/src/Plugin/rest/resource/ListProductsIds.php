<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a resource to get all products ids
 *
 * @RestResource(
 *   id = "product_ids_resource",
 *   label = @Translation("List all products ids"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/products-ids"
 *   }
 * )
 */
class ListProductsIds extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $data = [];
    $query = \Drupal::entityQuery('commerce_product')
      ->condition('status', 1)
      ->accessCheck(false);
    $vids = $query->execute();
    $data[] = implode(',', $vids);

    $response = [
      'status' => 200,
      'type' => 'All Product Ids',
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
