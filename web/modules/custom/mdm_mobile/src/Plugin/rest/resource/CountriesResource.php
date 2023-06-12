<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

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
 *   id = "countries_all_resource",
 *   label = @Translation("All countries"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/countries/all"
 *   }
 * )
 */
class CountriesResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $data = [];

    $countries = \Drupal::service('country_manager')->getList();
    foreach ($countries as $k => $country) {
      $data[$k]['code'] = $k;
      $data[$k]['name'] = $country;
      $subdivisionRepository = new SubdivisionRepository();

      $states = $subdivisionRepository->getAll([$k]);
      foreach ($states as $key => $state) {
        $data[$k]['subdivisions'][$key]['code'] = $state->getCode();
        $data[$k]['subdivisions'][$key]['name'] = $state->getName();
        $data[$k]['subdivisions'][$key]['cities'] = $state->getChildren()->getKeys();
      }
      if ($data[$k]['subdivisions']) {
        $data[$k]['subdivisions'] = array_values($data[$k]['subdivisions']);
      }
    }
    $data = array_values($data);

   $response = [
      'status' => 200,
      'type' => 'Countries',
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
