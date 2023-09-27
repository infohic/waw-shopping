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
    $data = [
      'iosVersion' => '2.1',
      'androidVersion' => '1.0.14',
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
