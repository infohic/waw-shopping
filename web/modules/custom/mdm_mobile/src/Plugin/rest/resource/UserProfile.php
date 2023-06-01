<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal;
use Drupal\commerce_order\AddressBook;
use Drupal\commerce_order\Entity\Order;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;

/**
 * Provides a resource to search products
 *
 * @RestResource(
 *   id = "user_profile_resource",
 *   label = @Translation("User profile"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/user"
 *   }
 * )
 */
class UserProfile extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $data = [];

    $user = User::load(Drupal::currentUser()->id());

    if (!$user->isAnonymous()) {

      // User data
      $data['info']['id'] = $user->id();
      $data['info']['name'] = $user->getAccountName();
      $data['info']['email'] = $user->getEmail();
      $data['info']['phoneNumber'] = $user->field_telephone->getString();
      $data['info']['dateOfBirth'] = $user->field_date_of_birth->getString();
      if ($user->get('user_picture')->entity) {
        $data['info']['picture'] = Drupal::service('file_url_generator')->generateAbsoluteString($user->get('user_picture')->entity->getFileUri());
      } else {
        $data['info']['picture'] = "";
      }
      $data['info']['agreeToTerms'] = (bool)$user->field_agree->getValue();

      // Newsletter subscription
      $subscriber = Drupal\simplenews\Entity\Subscriber::loadByUid($user->id());
      $subscriptions = $subscriber->getSubscribedNewsletterIds();
      if (empty($subscriptions)) {
        $data['subscriptions'] = [];
      } else {
        foreach ($subscriptions as $key => $subscription) {
          $data['subscriptions'][$key]['id'] = $subscription;
          $data['subscriptions'][$key]['status'] = (bool)$subscriber->getSubscription($subscription)->status;
        }
      }

      // Orders
      $orders = Drupal::entityTypeManager()
        ->getStorage('commerce_order')
        ->loadByProperties(['uid' => $user->id()]);

      $orders = array_values($orders);

      foreach ($orders as $n => $order) {
        // Listing orders without the one referenced to current cart order
        if (!$order->cart->value) {
          $shipping = $order->shipments->first()->entity;

          $item_ids[] = $order->order_items->target_id;
          $purchased_products = Drupal\commerce_order\Entity\OrderItem::loadMultiple($item_ids);
          $purchased_products = array_values($purchased_products);

          $data['orders'][$n]['orderId'] = $order->order_id->value;
          $data['orders'][$n]['orderNumber'] = $order->order_number->value;
          $data['orders'][$n]['email'] = Order::load($order->order_id->value)->getEmail();
          $data['orders'][$n]['orderPlaced'] = Drupal::service('date.formatter')->format($order->placed->value, 'short');
          $data['orders'][$n]['orderCompleted'] = $order->completed->value ? Drupal::service('date.formatter')->format($order->completed->value, 'short') : null;
          $data['orders'][$n]['orderStatus'] = $order->state->value;
          $data['orders'][$n]['orderShippingPrice'] = $shipping->amount;
          $data['orders'][$n]['orderSubtotalPrice'][0]['number'] = Order::load($order->order_id->value)->getSubtotalPrice()->getNumber();
          $data['orders'][$n]['orderSubtotalPrice'][0]['currency_code'] = Order::load($order->order_id->value)->getSubtotalPrice()->getCurrencyCode();
          $data['orders'][$n]['orderTotalPrice'] = $order->total_price;
          $data['orders'][$n]['orderTotalPaid'] = $order->total_paid;
          $data['orders'][$n]['orderBillingInfo'] = Order::load($order->order_id->value)->getBillingProfile()->address;
          $data['orders'][$n]['orderShippingInfo'] = $shipping->shipping_profile->first()->entity->address;
          $data['orders'][$n]['orderShippingMethod'] = $shipping->shipping_method->first()->entity->plugin->target_plugin_configuration["rate_label"];
          foreach ($purchased_products as $i => $purchased_product) {
            $data['orders'][$n]['orderItems'][$i]['variationId'] = $purchased_product->getPurchasedEntityId();
            $data['orders'][$n]['orderItems'][$i]['productId'] = $purchased_product->getPurchasedEntity()->product_id->target_id;
          }
        }
      }

      // Address book
      $profiles = $user->customer_profiles;
      foreach ($profiles as $k => $profile) {
        $data['addressBook'][$k]['address'] = Drupal::entityTypeManager()->getStorage('profile')->load($profile->target_id)->address;
        $data['addressBook'][$k]['phoneNumber'] = Drupal::entityTypeManager()->getStorage('profile')->load($profile->target_id)->field_phone->value;
      }

      // Payment methods
    }

    $response = [
      'status' => 200,
      'type' => 'User profile',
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
