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
 *   id = "change-order-status",
 *   label = @Translation("Change order status"),
 *   uri_paths = {
 *     "create" = "/api/v1/change-order-status"
 *   }
 * )
 */
class ChangeOrderStatus extends ResourceBase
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
    $status = $data['status'];

    if($status == 'completed' || $status == 'by_octopus') {
      $order->set('state', $status);
      $order->save();

      $response = [
        'status' => 200,
        'type' => 'Change status of order',
        'message' => t('Success'),
        'data' => OrderDataBuilder::create($order, false)->getData(),
      ];
    } else {


      $response = [
        'status' => 200,
        'type' => 'Change status of order',
        'message' => t('Wrong status selected'),
        'data' => null,
      ];

    }
    return new JsonResponse($response, 200);
  }
}
