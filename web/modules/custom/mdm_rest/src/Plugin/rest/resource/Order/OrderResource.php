<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Order;

use Drupal\commerce_order\Entity\Order;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "order_by_id",
 *   label = @Translation("Order by id"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/orders/{id}"
 *   }
 * )
 */
class OrderResource extends ResourceBase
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

    $response = [
      'status' => 200,
      'type' => 'Order by id',
      'message' => t('Success'),
      'data' => OrderDataBuilder::create($order, false)->getData(),
    ];
    return new JsonResponse($response, 200);
  }
}
