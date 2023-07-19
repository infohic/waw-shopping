<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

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
    $shippingAddress = $data['shipping']['address'];
    $shippingMethodId = $data['shipping']['methodId'];
    $phone = $data['shipping']['phoneNumber'];

    $shipment = OrderHelper::prepareOrderForPaymentProcess($order, $shippingAddress);
    $shipment->getShippingProfile()->set('field_phone', $phone)->save();
    /** @var EntityReferenceFieldItemList $firstShipment */
    $firstShipment = $order->shipments->first();

    if($shippingMethodId) {
      $firstShipment->entity->set('shipping_method', $shippingMethodId)->save();
      $shippingMethod = ShippingMethod::load($shippingMethodId);
      $rates = $shippingMethod->getPlugin()->calculateRates($firstShipment->entity);
      $shippingMethod->getPlugin()->selectRate($shipment, $rates[0]);
      /** @var ShipmentManager $shipmentManager */
      $shipmentManager = \Drupal::service('commerce_shipping.shipment_manager');
      $shipmentManager->applyRate($firstShipment->entity, $rates[0]);
      $firstShipment->entity->save();
      $order->set('shipments', [$firstShipment->entity]);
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
