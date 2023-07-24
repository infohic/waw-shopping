<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Order;

use Drupal\commerce_order\Entity\Order;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderDataBuilder;
use Drupal\mdm_rest\Helpers\OrderHelper;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "order info enter",
 *   label = @Translation("Order info enter"),
 *   uri_paths = {
 *     "create" = "/api/v1/order-information-enter"
 *   }
 * )
 */
class OrderInfoEnterResource extends ResourceBase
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
    $profileId = $data['shipping']['addressBookId'];

    $shipment = OrderHelper::prepareOrderForPaymentProcess($order, $profileId);
    OrderHelper::recalculateShipping($shipment);
    $shipment->save();
    $order->save();

    $response = [
      'status' => 200,
      'type' => 'Order info enter',
      'message' => t('Success'),
      'data' => OrderDataBuilder::create($order, false)->getData(),
    ];
    return new JsonResponse($response, 200);
  }
}
