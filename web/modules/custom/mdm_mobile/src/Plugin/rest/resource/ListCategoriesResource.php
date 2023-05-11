<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce_product\Entity\ProductVariation;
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

      $termDataAll[$term->name]["id"] = $term->tid;
      $termDataAll[$term->name]["name"] = $term->name;
      $termDataAll[$term->name]["image"] = $image;

      $query = \Drupal::entityQuery('commerce_product_variation')
        ->condition('field_category', $term->tid)
        ->condition('status', 1)
        ->accessCheck(false);
      $vids = $query->execute();
      $variations = ProductVariation::loadMultiple($vids);
      foreach ($variations as $variation) {
        $termDataAll[$term->name]["product_ids"][] = $variation->get('product_id')->getString();
        $termDataAll[$term->name]["product_ids"] = array_unique($termDataAll[$term->name]["product_ids"]);
      }

      $terms_2 =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, $term->tid, 1);
      foreach($terms_2 as $term_2){
        $termDataAll[$term->name]['subcategories'][$term_2->name]["id"] = $term_2->tid;
        $termDataAll[$term->name]['subcategories'][$term_2->name]["name"] = $term_2->name;

        $query_2 = \Drupal::entityQuery('commerce_product_variation')
          ->condition('field_category', $term_2->tid)
          ->condition('status', 1)
          ->accessCheck(false);
        $vids_2 = $query_2->execute();
        $variations_2 = ProductVariation::loadMultiple($vids_2);
        foreach ($variations_2 as $variation_2) {
          $termDataAll[$term->name]['subcategories'][$term_2->name]["product_ids"][] = $variation_2->get('product_id')->getString();
          $termDataAll[$term->name]['subcategories'][$term_2->name]["product_ids"] = array_unique($termDataAll[$term->name]['subcategories'][$term_2->name]["product_ids"]);
        }

        $terms_3 =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, $term_2->tid, 1);
        foreach($terms_3 as $term_3){
          $termDataAll[$term->name]['subcategories'][$term_2->name]['subcategories'][$term_3->name]["id"] = $term_3->tid;
          $termDataAll[$term->name]['subcategories'][$term_2->name]['subcategories'][$term_3->name]["name"] = $term_3->name;

          $query_3 = \Drupal::entityQuery('commerce_product_variation')
            ->condition('field_category', $term_3->tid)
            ->condition('status', 1)
            ->accessCheck(false);
          $vids_3 = $query_3->execute();
          $variations_3 = ProductVariation::loadMultiple($vids_3);

          foreach ($variations_3 as $variation_3) {
            $termDataAll[$term->name]['subcategories'][$term_2->name]['subcategories'][$term_3->name]["product_ids"][] = $variation_3->get('product_id')->getString();
            $termDataAll[$term->name]['subcategories'][$term_2->name]['subcategories'][$term_3->name]["product_ids"] = array_unique($termDataAll[$term->name]['subcategories'][$term_2->name]['subcategories'][$term_3->name]["product_ids"]);
          }
        }
      }
    }
    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($termDataAll, 200))->addCacheableDependency($build);
  }
}
