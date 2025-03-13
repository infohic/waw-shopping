<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Order;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_shipping\ShippingMethodStorage;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderDataBuilder;
use Drupal\mdm_rest\Helpers\OrderHelper;
use Drupal\profile\Entity\Profile;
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
   * @throws EntityStorageException
   */
  public function post($data): JsonResponse
  {
    $order = Order::load($data['orderId']);
    $profileId = $data['shipping']['addressBookId'];
    $email = $data['email'];

    if (!empty($profileId)) {
      $shipment = OrderHelper::prepareOrderForPaymentProcess($order, $profileId);
      $shipment->save();

      $profile = Profile::load($profileId);
      $order_profile = Profile::create([
        'type' => 'customer',
        'address' => [],
      ]);
      $order_profile->populateFromProfile($profile);
      $order_profile->save();
      $order->setBillingProfile($order_profile);

      /** @var ShippingMethodStorage $storage */
      $storage = \Drupal::entityTypeManager()->getStorage('commerce_shipping_method');
      $shippingMethods = $storage->loadMultipleForShipment($shipment);
      foreach ($shippingMethods as $shippingMethod) {
        $shipment->setShippingMethod($shippingMethod);
        $shipment->save();

        $order->set('shipments', [$shipment]);
        $order->save();

        OrderHelper::recalculateShipping($shipment);
        $order->save();
      }
    }

    if (!empty($email)) {
      $order->setEmail($email);
    }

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
