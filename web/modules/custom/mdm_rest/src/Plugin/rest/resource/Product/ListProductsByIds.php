<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Product;

use Drupal\commerce_product\Entity\Product;
use Drupal\Core\Cache\Cache;
use Drupal\mdm_rest\Helpers\DataBuilder\Product\ProductDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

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
    // Define a cache ID based on the input parameters (product IDs).
    $cache_id = 'mdm_rest_products_by_ids:' . \Drupal::request()->get('ids');

    // Check if the data is available in the cache.
    $cache_data = \Drupal::cache()->get($cache_id);

    if ($cache_data) {
      // If cached data is available, return it.
      $response = $cache_data->data;
    } else {
      // If data is not in the cache, fetch and generate the response.
      $data = [];
      $ids = \Drupal::request()->get('ids');
      $values = explode(',', $ids);
      $productIds = array_combine($values, $values);
      $productData = [];

      if (!empty($productIds)) {
        $products = Product::loadMultiple($productIds);
        $products = array_values($products);

        foreach ($products as $product) {
          $productData[] = ProductDataBuilder::create($product)->getData();
        }
      }

      $response = [
        'status' => 200,
        'type' => 'Products by Ids',
        'message' => t('Success'),
        'data' => $productData,
      ];

      // Store the response data in the cache for future use.
      \Drupal::cache()->set($cache_id, $response, Cache::PERMANENT, ['mdm_rest']);

    }

    return new JsonResponse($response, 200);
  }
}
