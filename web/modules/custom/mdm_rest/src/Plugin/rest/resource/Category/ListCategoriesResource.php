<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Category;

use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "categories_resource",
 *   label = @Translation("List categories resource"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/categories"
 *   }
 * )
 */
class ListCategoriesResource extends ResourceBase {

  /**
   * Responds to GET requests.
   */
  public function get() {
    // Get the stream wrapper manager service.
    $stream_wrapper_manager = \Drupal::service('stream_wrapper_manager');

    // Define the file path using the public scheme.
    $file_path = 'public://json/categories.json';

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
        'type' => 'Categories',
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
