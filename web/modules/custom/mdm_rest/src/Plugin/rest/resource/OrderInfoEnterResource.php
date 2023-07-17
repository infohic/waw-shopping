<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_payment\Entity\PaymentGateway;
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
//    $order = Order::load($id);
    $paymentGateway = PaymentGateway::loadMultiple();

    dd($paymentGateway);

    $response = [
      'message' => t('Success'),
      'data' => [],
    ];
    return new JsonResponse($response, 200);
  }
}
