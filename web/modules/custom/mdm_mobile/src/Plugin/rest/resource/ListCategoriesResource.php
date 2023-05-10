<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "categories_resource",
 *   label = @Translation("List categories resource"),
 *   uri_paths = {
 *     "canonical" = "/api/categories"
 *   }
 * )
 */
class ListCategoriesResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $vid = 'categories';
    $terms =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, 0, 1);
    $termDataAll = [];
    foreach ($terms as $term) {
      $term_obj = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($term->tid);
      $image = \Drupal::service('file_url_generator')->generateAbsoluteString($term_obj->get('field_image')->entity->getFileUri());
      $query = \Drupal::entityQuery('commerce_product_variation')
        ->condition('field_category', $term->tid)
        ->condition('status', 1)
        ->accessCheck(false);
      $variations = $query->execute();

      $termDataAll[$term->name]["id"] = $term->tid;
      $termDataAll[$term->name]["name"] = $term->name;
      $termDataAll[$term->name]["image"] = $image;
      $termDataAll[$term->name]["variations_id"] = array_keys($variations);
      $terms_2 =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, $term->tid, 1);
      foreach($terms_2 as $term_2){
        $query = \Drupal::entityQuery('commerce_product_variation')
          ->condition('field_category', $term_2->tid)
          ->condition('status', 1)
          ->accessCheck(false);
        $variations = $query->execute();
        $termDataAll[$term->name][$term_2->name]["id"] = $term_2->tid;
        $termDataAll[$term->name][$term_2->name]["name"] = $term_2->name;
        $termDataAll[$term->name][$term_2->name]["variations_id"] = array_keys($variations);
        $terms_3 =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, $term_2->tid, 1);
        foreach($terms_3 as $term_3){
          $query = \Drupal::entityQuery('commerce_product_variation')
            ->condition('field_category', $term_3->tid)
            ->condition('status', 1)
            ->accessCheck(false);
          $variations = $query->execute();
          $termDataAll[$term->name][$term_2->name][$term_3->name]["id"] = $term_3->tid;
          $termDataAll[$term->name][$term_2->name][$term_3->name]["name"] = $term_3->name;
          $termDataAll[$term->name][$term_2->name][$term_3->name]["variations_id"] = array_keys($variations);
        }
      }
    }
    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    $response = [
      'status' => 200,
      'message' => t('Success'),
      'type' => 'Categories',
      'data' => $termDataAll,
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
