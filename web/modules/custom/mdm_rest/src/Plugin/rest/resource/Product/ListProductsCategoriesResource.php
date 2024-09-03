<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Product;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides a resource to get products info by category
 *
 * @RestResource(
 *   id = "product_category_info_resource",
 *   label = @Translation("List all products by category"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/category-products/{category_id}"
 *   }
 * )
 */
class ListProductsCategoriesResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get($category_id = null) {
    $data = [];

    $category = Term::load($category_id);

    $stream_wrapper_manager = \Drupal::service('stream_wrapper_manager');

    // Define the file path using the public scheme.
    $file_path = 'public://json/' . $category->getName(). '.json';

    // Convert the stream wrapper URI to a real file path.
    $real_path = $stream_wrapper_manager->getViaUri($file_path)->realpath();

    // Check if the file exists.
    if (file_exists($real_path)) {
      // Read the file contents.
      $file_contents = file_get_contents($real_path);

      // Decode the JSON data.
      $response = json_decode($file_contents, TRUE);
    }
    else {
      // Handle the error when the file does not exist.
      \Drupal::logger('rg_product')->error('File not found: @file', ['@file' => $real_path]);
      $response = [
        'status' => 200,
        'type' => 'Products by Brands',
        'message' => t('Success'),
        'data' => [],
      ];
    }

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];

    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
