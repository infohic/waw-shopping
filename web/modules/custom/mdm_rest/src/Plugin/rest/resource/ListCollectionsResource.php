<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "collections_resource",
 *   label = @Translation("List collections resource"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/collections"
 *   }
 * )
 */
class ListCollectionsResource extends ResourceBase {

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $vid = 'product_collections';
    $terms =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, 0, 1);
    $termDataAll = [];
    foreach ($terms as $key => $term) {
      $term_obj = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($term->tid);
      $image = DataHelper::getImageAbsoluteSrc($term_obj->field_image_1);
      $link = $term_obj->get('field_link_1')->uri;

      $termDataAll[$key]["id"] = $term->tid;
      $termDataAll[$key]["name"] = $term->name;
      $termDataAll[$key]["body"] = trim(preg_replace('/\s+/', ' ', strip_tags($term_obj->description->value)));
      $termDataAll[$key]["image"] = $image;
      $termDataAll[$key]["link"] = $link;

      $entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');

      $query = $entity_storage->getQuery()
        ->condition('field_collection', $term->tid)
        ->condition('status', 1)
        ->accessCheck(false);

      $vids = $query->execute();
      $variations = ProductVariation::loadMultiple($vids);
      foreach ($variations as $variation) {
        $termDataAll[$key]["product_ids"][] = $variation->get('product_id')->getString();
        $termDataAll[$key]["product_ids"] = array_unique($termDataAll[$key]["product_ids"]);
      }
    }
    $response = [
      'status' => 200,
      'type' => 'Collections',
      'message' => t('Success'),
      'data' => $termDataAll,
    ];
    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }

}
