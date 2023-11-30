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
    foreach ($terms as $key => $term) {
      $term_obj = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($term->tid);
      $image = DataHelper::getImageAbsoluteSrc($term_obj->field_image);

      $entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');

      $query = $entity_storage->getQuery()
        ->condition('field_category', $term->tid)
        ->condition('status', 1)
        ->accessCheck(false);

      $vids = $query->execute();
      if (!empty($vids)) {
        $variations = ProductVariation::loadMultiple($vids);

        $termDataAll[$key]["id"] = $term->tid;
        $termDataAll[$key]["name"] = $term->name;
        $termDataAll[$key]["image"] = $image;

        foreach ($variations as $variation) {
          $termDataAll[$key]["product_ids"][] = $variation->get('product_id')->getString();
          $termDataAll[$key]["product_ids"] = array_unique($termDataAll[$key]["product_ids"]);
        }

        $terms_2 = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, $term->tid, 1);
        foreach ($terms_2 as $key_2 => $term_2) {
          $termDataAll[$key]['subcategories'][$key_2]["id"] = $term_2->tid;
          $termDataAll[$key]['subcategories'][$key_2]["name"] = $term_2->name;

          $query_2 = $entity_storage->getQuery()
            ->condition('field_category', $term_2->tid)
            ->condition('status', 1)
            ->accessCheck(false);

          $vids_2 = $query_2->execute();
          if (!empty($vids_2)) {
            $variations_2 = ProductVariation::loadMultiple($vids_2);
            foreach ($variations_2 as $variation_2) {
              $termDataAll[$key]['subcategories'][$key_2]["product_ids"][] = $variation_2->get('product_id')->getString();
              $termDataAll[$key]['subcategories'][$key_2]["product_ids"] = array_unique($termDataAll[$key]['subcategories'][$key_2]["product_ids"]);
            }

            $terms_3 = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, $term_2->tid, 1);
            foreach ($terms_3 as $key_3 => $term_3) {
              $termDataAll[$key]['subcategories'][$key_2]['subcategories'][$key_3]["id"] = $term_3->tid;
              $termDataAll[$key]['subcategories'][$key_2]['subcategories'][$key_3]["name"] = $term_3->name;

              $query_3 = $entity_storage->getQuery()
                ->condition('field_category', $term_3->tid)
                ->condition('status', 1)
                ->accessCheck(false);

              $vids_3 = $query_3->execute();
              if (!empty($vids_3)) {
                $variations_3 = ProductVariation::loadMultiple($vids_3);

                foreach ($variations_3 as $variation_3) {
                  $termDataAll[$key]['subcategories'][$key_2]['subcategories'][$key_3]["product_ids"][] = $variation_3->get('product_id')->getString();
                  $termDataAll[$key]['subcategories'][$key_2]['subcategories'][$key_3]["product_ids"] = array_unique($termDataAll[$key]['subcategories'][$key_2]['subcategories'][$key_3]["product_ids"]);
                }
              }
            }
          }
        }
      }
    }

    $data = array_values($termDataAll);

    $response = [
      'status' => 200,
      'type' => 'Categories',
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
