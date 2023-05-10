<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce\Context;
use Drupal\commerce_cart\CartManager;
use Drupal\commerce_cart\CartProvider;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_order\Entity\OrderType;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\rest\ModifiedResourceResponse;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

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

    if($order != null) {

      $orderService = new OrderService();

      $data = $orderService->orderInfo($order);

      $response = [
        'message' => t('Success'),
        'data' => $data,
      ];
      return new JsonResponse($response, 200);
    }
    else{
      $response = [
        'message' => t('Can\'t find order with that id'),
        'data' => [],
      ];
      return new JsonResponse($response, 404);
    }
  }
}
