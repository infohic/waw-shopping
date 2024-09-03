<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Drupal\commerce_store\Entity\Store;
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
class CountriesResource extends ResourceBase {

  /**
   * Responds to GET requests.
   */
  public function get() {
    $data = [];
    // Load the default store to get the allowed countries.
    $store = Store::load(1);

    if ($store) {
      // Get the list of allowed countries.
      $allowed_countries = $store->get('shipping_countries')->getValue();

      // Convert the list of allowed countries into an array of country codes.
      $allowed_country_codes = array_map(function ($item) {
        return $item['value'];
      }, $allowed_countries);

      $country_manager = \Drupal::service('address.country_repository');
      $subdivisionRepository = new SubdivisionRepository();

      foreach ($allowed_country_codes as $country_code) {
        $country = $country_manager->get($country_code);
        if ($country) {
          $data[$country_code]['code'] = $country_code;
          $data[$country_code]['name'] = $country->getName();

          $states = $subdivisionRepository->getAll([$country_code]);
          foreach ($states as $key => $state) {
            $data[$country_code]['subdivisions'][$key]['code'] = $state->getCode();
            $data[$country_code]['subdivisions'][$key]['name'] = $state->getName();
            $data[$country_code]['subdivisions'][$key]['cities'] = $state->getChildren()->getKeys();
          }

          if (!empty($data[$country_code]['subdivisions'])) {
            $data[$country_code]['subdivisions'] = array_values($data[$country_code]['subdivisions']);
          }
        }
      }
    }

    $data = array_values($data);

    $response = [
      'status' => 200,
      'type' => 'Countries',
      'message' => $this->t('Success'),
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
