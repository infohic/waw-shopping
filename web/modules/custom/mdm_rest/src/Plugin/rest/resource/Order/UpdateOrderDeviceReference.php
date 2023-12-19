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
 *   id = "update-order-device",
 *   label = @Translation("Update order device reference"),
 *   uri_paths = {
 *     "create" = "/api/v1/update-order-device"
 *   }
 * )
 */
class UpdateOrderDeviceReference extends ResourceBase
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
    $device = $data['device'];
    $os = $data['payment'];

    if (!empty($order) && !empty($device) && !empty($os)) {
      $order->set('field_device', $device);
      $order->set('field_payment', $os);
      $order->save();

      $response = [
        'status' => 200,
        'type' => 'Update order device reference',
        'message' => t('Success'),
        'data' => OrderDataBuilder::create($order, false)->getData(),
      ];
    } else {
      $response = [
        'status' => 200,
        'type' => 'Update order device reference',
        'message' => t('Error'),
        'data' => null,
      ];
    }
    return new JsonResponse($response, 200);
  }
}
