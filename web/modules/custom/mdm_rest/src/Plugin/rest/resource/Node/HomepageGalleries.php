<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Node;

use Drupal\mdm_rest\Helpers\DataBuilder\Node\HomepageGalleryDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a frontpage featured products block.
 *
 * @RestResource(
 *   id = "front_page_galleries",
 *   label = @Translation("Galleries on front page"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/frontpage-galleries"
 *   }
 * )
 */
class HomepageGalleries extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $nodeStorage = \Drupal::entityTypeManager()->getStorage('node');

    $galleryNodes = $nodeStorage->loadByProperties([
      'type' => 'gallery',
      'promote' => 1
    ]);

    $data = [];
    foreach ($galleryNodes as $node){
      $data[] = HomepageGalleryDataBuilder::create($node)->getData();
    }


    $response = [
      'status' => 200,
      'type' => 'Frontpage galleries',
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
