<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Node;

use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "product_taxonomy_collections",
 *   label = @Translation("Product taxonomy collections"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/product-taxonomy-collections"
 *   }
 * )
 */
class TaxonomyTermCollectionsResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $vid = 'product_collections';
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid, 0, 1);
    $fileGenerator = \Drupal::service('file_url_generator');
    $termDataAll = [];
    foreach ($terms as $key => $term) {
      $term = Term::load($term->tid);
      if ($term->field_image_1) {
        $termImage = $term->field_image_1;
        $imageSrc = $fileGenerator->generateAbsoluteString($termImage->entity->uri->value);
      }

      $termDataAll[] = [
        'name' => $term->getName(),
        'description' => $term->getDescription(),
        'image' => $imageSrc ?? null,
      ];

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
