<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Product;

use Drupal\commerce_product\Entity\Product;
use Drupal\mdm_rest\Helpers\DataBuilder\Product\ProductDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides a resource to get products by ids
 *
 * @RestResource(
 *   id = "products_by_brands",
 *   label = @Translation("List products by brands"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/products-by-brands"
 *   }
 * )
 */
class ListProductsByBrand extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $vid = 'brands';
    $parent_term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['name' => 'Shop By Brand']);
    $parent_term = reset($parent_term);

    $terms =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, $parent_term->id(), 1);
    $productsData = [];
    /**
     * @var Term $term
     */
    foreach ($terms as $key => $term) {
      $term = Term::load($term->tid);
      // Temporary excluding brands from api
      if ($term->getName() !== 'Beesline' && $term->getName() !== 'Caudalie' && $term->getName() !== 'Nuxe') {
        $products = array_keys(\Drupal::entityTypeManager()->getStorage('commerce_product')->loadByProperties(['field_brand' => $term->getName()]));
        $productsVariations = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadByProperties(['field_brand' => $term->id()]);

        foreach ($productsVariations as $variation) {
          if (!in_array($productId = (int)$variation->getProductId(), $products)) {
            $products[] = $productId;
          }
        }
        $productData = [
          'id' => $term->id(),
          'name' => $term->getName(),
          'product_ids' => $products
        ];
        $productsData[] = $productData;
      }
    }

    $response = [
      'status' => 200,
      'type' => 'Products by Ids',
      'message' => t('Success'),
      'data' => $productsData,
    ];

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
