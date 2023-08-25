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
 *   id = "deliver-order",
 *   label = @Translation("Deliver order"),
 *   uri_paths = {
 *     "create" = "/api/v1/deliver-order"
 *   }
 * )
 */
class DeliverOrder extends ResourceBase
{

  /**
   * Responds to POST requests.
   *
   * Returns a list of bundles for specified entity.
   *
   * @return JsonResponse Throws exception expected.
   * Throws exception expected.
   */
  public function post($data): JsonResponse
  {
    $order = Order::load($data['orderId']);

    $order->set('state','delivered');

    $order->save();

    $response = [
      'status' => 200,
      'type' => 'Order by id',
      'message' => t('Success'),
      'data' => OrderDataBuilder::create($order, false)->getData(),
    ];
    return new JsonResponse($response, 200);
  }
}
