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
    $vid = 'categories';
    $entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

    // Load all top-level terms.
    $terms = $term_storage->loadTree($vid, 0, 1);

    $termDataAll = [];
    foreach ($terms as $key => $term) {
      $term_obj = $term_storage->load($term->tid);
      $image = DataHelper::getImageAbsoluteSrc($term_obj->field_image);

      // Load all variations related to the current term.
      $query = $entity_storage->getQuery()
        ->condition('field_category', $term->tid)
        ->condition('status', 1);
      $vids = $query->execute();

      if (!empty($vids)) {
        // Use load method for each entity with specific fields.
        $variations = $entity_storage->loadMultiple($vids);

        $termDataAll[$key]["id"] = $term->tid;
        $termDataAll[$key]["name"] = $term->name;
        $termDataAll[$key]["image"] = $image;

        foreach ($variations as $variation) {
          // Load only necessary fields for each variation.
          $variation = ProductVariation::load($variation->id());
          $termDataAll[$key]["product_ids"][] = $variation->get('product_id')->getString();
          $termDataAll[$key]["product_ids"] = array_unique($termDataAll[$key]["product_ids"]);
        }

        // Load subcategories.
        $terms_2 = $term_storage->loadTree($vid, $term->tid, 1);
        foreach ($terms_2 as $key_2 => $term_2) {
          // Load all variations for subcategories in a single query.
          $query_2 = $entity_storage->getQuery()
            ->condition('field_category', $term_2->tid)
            ->condition('status', 1);
          $vids_2 = $query_2->execute();

          if (!empty($vids_2)) {
            // Use load method for each entity with specific fields.
            $variations_2 = $entity_storage->loadMultiple($vids_2);

            $termDataAll[$key]['subcategories'][$key_2]["id"] = $term_2->tid;
            $termDataAll[$key]['subcategories'][$key_2]["name"] = $term_2->name;

            foreach ($variations_2 as $variation_2) {
              // Load only necessary fields for each variation.
              $variation_2 = ProductVariation::load($variation_2->id());
              $termDataAll[$key]['subcategories'][$key_2]["product_ids"][] = $variation_2->get('product_id')->getString();
              $termDataAll[$key]['subcategories'][$key_2]["product_ids"] = array_unique($termDataAll[$key]['subcategories'][$key_2]["product_ids"]);
            }

            // Load sub-subcategories.
            $terms_3 = $term_storage->loadTree($vid, $term_2->tid, 1);
            foreach ($terms_3 as $key_3 => $term_3) {
              // Load all variations for sub-subcategories in a single query.
              $query_3 = $entity_storage->getQuery()
                ->condition('field_category', $term_3->tid)
                ->condition('status', 1);
              $vids_3 = $query_3->execute();

              if (!empty($vids_3)) {
                // Use load method for each entity with specific fields.
                $variations_3 = $entity_storage->loadMultiple($vids_3);

                $termDataAll[$key]['subcategories'][$key_2]['subcategories'][$key_3]["id"] = $term_3->tid;
                $termDataAll[$key]['subcategories'][$key_2]['subcategories'][$key_3]["name"] = $term_3->name;

                foreach ($variations_3 as $variation_3) {
                  // Load only necessary fields for each variation.
                  $variation_3 = ProductVariation::load($variation_3->id());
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
