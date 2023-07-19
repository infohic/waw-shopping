<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\commerce\Context;
use Drupal\commerce_cart\CartManager;
use Drupal\commerce_cart\CartProvider;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_order\Entity\OrderType;
use Drupal\mdm_rest\Helpers\DataBuilder\OrderDataBuilder;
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

    $response = [
      'status' => 200,
      'type' => 'Order by id',
      'message' => t('Success'),
      'data' => OrderDataBuilder::create($order, false)->getData(),
    ];
    return new JsonResponse($response, 200);
  }
}
