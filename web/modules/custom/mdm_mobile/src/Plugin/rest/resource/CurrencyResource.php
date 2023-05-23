<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce_price\Entity\Currency;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a currency resource.
 *
 * @RestResource(
 *   id = "currency_resource",
 *   label = @Translation("Currency resource"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/currency"
 *   }
 * )
 */
class CurrencyResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
   $data = [];
   $currency = Currency::loadMultiple();
   $currency = array_values($currency);

   foreach ($currency as $key => $value) {
     $data[$key]['code'] = $value->getCurrencyCode();
     $data[$key]['name'] = $value->getName();
     $data[$key]['numeric_code'] = $value->getNumericCode();
     $data[$key]['symbol'] = $value->getSymbol();
   }


   $response = [
      'status' => 200,
      'type' => 'Currency',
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
