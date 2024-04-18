<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use CommerceGuys\Addressing\Country\Country;
use CommerceGuys\Addressing\Country\CountryRepository;
use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Drupal\address\LabelHelper;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "mobile_app_version",
 *   label = @Translation("Mobile app version"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/mobile-app-version"
 *   }
 * )
 */
class MobileAppVersionResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product');

    $query = $entity_storage->getQuery()
      ->condition('status', 1)
      ->sort('changed', 'DESC')
      ->range(0, 1)
      ->accessCheck(false);

    $id = $query->execute();

    if (!empty($id)) {
      $product_id = reset($id);
      $product = $entity_storage->load($product_id);
      $timestamp = $product->get('changed')->value;
      $changedDate = \Drupal::service('date.formatter')->format($timestamp, 'custom', 'Y-m-d H:i:s', 'UTC');
    } else {
      $changedDate = NULL;
    }

    $data = [
      'iosVersion' => '4.2',
      'androidVersion' => '1.0.34',
      'timestamp' => $changedDate
    ];

    $response = [
      'status' => 200,
      'type' => 'Mobile app version',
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
