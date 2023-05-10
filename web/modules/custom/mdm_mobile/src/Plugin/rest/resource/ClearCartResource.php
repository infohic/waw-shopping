<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce\Context;
use Drupal\commerce_cart\CartManager;
use Drupal\commerce_cart\CartProvider;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_order\Entity\OrderType;
use Drupal\Component\Serialization\Json;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\rest\ModifiedResourceResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "clear_cart_resource",
 *   label = @Translation("Clear cart"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/cart-clear"
 *   }
 * )
 */
class ClearCartResource extends ResourceBase
{

  /**
   * Responds to DELETE requests.
   *
   * Returns a list of bundles for specified entity.
   *
   * @return JsonResponse Throws exception expected.
   * Throws exception expected.
   */
  public function delete(Request $request): JsonResponse
  {
    $data = Json::decode($request->getContent());
    $type = $data['order_type'];
    $store = \Drupal::service('commerce_store.current_store')->getStore();
    $order_type = OrderType::load($type);

    if ($order_type != null) {
      $cart = \Drupal::service('commerce_cart.cart_provider')->getCart($order_type->id(), $store);
      /** @var CartManager $cartmanager */
      $cartmanager = \Drupal::service('commerce_cart.cart_manager');
      if ($cart != null) {
        $cartmanager->emptyCart($cart);
      }

      $response = [
        'message' => t('Success'),
        'data' => $data,
      ];
      return new JsonResponse($response, 200);
    } else {
      $response = [
        'message' => t("Can't find order type with id $type"),
        'data' => $data,
      ];
      return new JsonResponse($response, 404);
    }
  }
}
