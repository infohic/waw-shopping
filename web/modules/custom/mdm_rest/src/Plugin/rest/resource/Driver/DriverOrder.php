<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Driver;

use Drupal\commerce_order\Entity\Order;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderForDriverBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "Driver-order",
 *   label = @Translation("Driver order"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/driver-order/{id}"
 *   }
 * )
 */
class DriverOrder extends ResourceBase
{

  /**
   * Responds to GET requests.
   *
   * Returns a list of bundles for specified entity.
   *
   * @return JsonResponse Throws exception expected.
   * Throws exception expected.
   */
  public function get($id): JsonResponse
  {
    $order = Order::load($id);
    $options['items'] = true;
    $response = [
      'status' => 200,
      'type' => 'Driver order by id',
      'message' => t('Success'),
      'data' => OrderForDriverBuilder::create($order, $options)->getData(),
    ];
    return new JsonResponse($response, 200);
  }
}
