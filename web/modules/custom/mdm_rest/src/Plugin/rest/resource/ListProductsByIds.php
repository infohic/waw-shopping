<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\commerce_product\Entity\Product;
use Drupal\mdm_rest\Helpers\DataBuilder\ProductDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides a resource to get products by ids
 *
 * @RestResource(
 *   id = "product_by_ids_resource",
 *   label = @Translation("List products by ids"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/products/ids"
 *   }
 * )
 */
class ListProductsByIds extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $data = [];

    $ids = \Drupal::request()->get('ids');
    $values = explode(',', $ids);
    $productIds = array_combine($values, $values);

    $productData = [];

    if (!empty($productIds)) {
      $products = Product::loadMultiple($productIds);
      $products = array_values($products);

      foreach ($products as $product){
        $productData[] = ProductDataBuilder::create($product)->getData();
      }

    }

    $response = [
      'status' => 200,
      'type' => 'Products by Ids',
      'message' => t('Success'),
      'data' => $productData,
    ];

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
