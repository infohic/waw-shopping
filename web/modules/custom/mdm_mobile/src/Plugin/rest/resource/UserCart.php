<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal;
use Drupal\commerce_order\AddressBook;
use Drupal\commerce_order\Entity\Order;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;

/**
 * Provides a resource for profile current cart
 *
 * @RestResource(
 *   id = "user_cart_resource",
 *   label = @Translation("User cart"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/cart"
 *   }
 * )
 */
class UserCart extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $data = [];

    $user = User::load(Drupal::currentUser()->id());

    $orders = Drupal::entityTypeManager()
      ->getStorage('commerce_order')
      ->loadByProperties(['uid' => $user->id()]);

    $orders = array_values($orders);

    foreach ($orders as $order) {
      if ($order->cart->value) {
        $shipping = $order->shipments->first()->entity;

        $item_ids[] = $order->order_items->target_id;
        $purchased_products = Drupal\commerce_order\Entity\OrderItem::loadMultiple($item_ids);
        $purchased_products = array_values($purchased_products);

        $data[0]['orderId'] = $order->order_id->value;
        $data[0]['orderNumber'] = $order->order_number->value;
        $data[0]['email'] = Order::load($order->order_id->value)->getEmail();
        $data[0]['orderPlaced'] = $order->placed->value ? Drupal::service('date.formatter')->format($order->placed->value, 'short') : null;
        $data[0]['orderCompleted'] = $order->completed->value ? Drupal::service('date.formatter')->format($order->completed->value, 'short') : null;
        $data[0]['orderStatus'] = $order->state->value;
        $data[0]['orderShippingPrice'] = $shipping->amount;
        $data[0]['orderSubtotalPrice'][0]['number'] = Order::load($order->order_id->value)->getSubtotalPrice()->getNumber();
        $data[0]['orderSubtotalPrice'][0]['currency_code'] = Order::load($order->order_id->value)->getSubtotalPrice()->getCurrencyCode();
        $data[0]['orderTotalPrice'] = $order->total_price;
        $data[0]['orderTotalPaid'] = $order->total_paid;
//        $data[0]['orderBillingInfo'] = Order::load($order->order_id->value)->getBillingProfile()->address;
//        $data[0]['orderShippingInfo'] = $shipping->shipping_profile->first()->entity->address;
//        $data[0]['orderShippingMethod'] = $shipping->shipping_method->first()->entity->plugin->target_plugin_configuration["rate_label"];
        foreach ($purchased_products as $i => $purchased_product) {
          $data[0]['orderItems'][$i]['variationId'] = $purchased_product->getPurchasedEntityId();
          $data[0]['orderItems'][$i]['productId'] = $purchased_product->getPurchasedEntity()->product_id->target_id;
        }
      }
    }

      $response = [
        'status' => 200,
        'type' => 'User cart',
        'message' => t('Success'),
        'data' => $data,
      ];

      $build = [
        '#cache' => [
          'max-age' => 0,
        ],
      ];
      return (new ResourceResponse($response, 200))->addCacheableDependency($build);
    }
  }
