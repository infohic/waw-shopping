<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\commerce_order\AddressBook;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_shipping\Entity\Shipment;
use Drupal\commerce_shipping\Entity\ShippingMethod;
use Drupal\commerce_shipping\ShipmentManager;
use Drupal\commerce_shipping\ShippingOrderManager;
use Drupal\Core\Field\EntityReferenceFieldItemList;
use Drupal\mdm_rest\Helpers\DataBuilder\OrderDataBuilder;
use Drupal\mdm_rest\Helpers\OrderHelper;
use Drupal\profile\Entity\Profile;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\user\Entity\User;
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
    $profileInfo = Profile::load($data['shipping']['addressBookId']);
    $shippingAddress = $profileInfo->address[0] ?? ["country_code" => "MY"];
    $phone = $profileInfo->field_phone->value;

    $shipment = OrderHelper::prepareOrderForPaymentProcess($order, $shippingAddress);
    $shipment->getShippingProfile()->set('field_phone', $phone)->save();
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
