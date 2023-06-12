<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a country subdivisions' resource.
 *
 * @RestResource(
 *   id = "countries_resource",
 *   label = @Translation("Countries subdivisions resource"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/countries/{country}/subdivisions"
 *   }
 * )
 */
class CountriesSubdivisionsResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get($country)
  {
    $data = [];

    $subdivisionRepository = new SubdivisionRepository();

    $states = $subdivisionRepository->getAll([$country]);
    foreach ($states as $key => $state) {
      $data[$key]['code'] = $state->getCode();
      $data[$key]['name'] = $state->getName();
      $data[$key]['cities'] = $state->getChildren()->getKeys();
    }
    $data = array_values($data);

   $response = [
      'status' => 200,
      'type' => 'Country subdivisions',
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
