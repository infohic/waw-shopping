<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Order;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_shipping\ShippingMethodStorage;
use Drupal\Core\Field\EntityReferenceFieldItemList;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\ShippingMethodDataBuilder;
use Drupal\mdm_rest\Helpers\OrderHelper;
use Drupal\mdm_rest\Helpers\UserHelper;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "shipping_methods",
 *   label = @Translation("Shipping methods"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/shipping-methods"
 *   }
 * )
 */
class ShippingMethods extends ResourceBase
{

  /**
   * Responds to GET requests.
   *
   * Returns a list of bundles for specified entity.
   *
   * @return JsonResponse Throws exception expected.
   * Throws exception expected.
   */
  public function get(): JsonResponse
  {
    $orderId = \Drupal::request()->query->get('orderId');

    $order = Order::load($orderId);

    /** @var EntityReferenceFieldItemList $shipment */
    $shipment = $order->shipments->first();

    $profiles = UserHelper::findProfilesByShippingProps($shipment->entity);
    if($profiles) {
      $profileId = reset($profiles)->id();
    }

    $shipment = OrderHelper::prepareOrderForPaymentProcess($order, $profileId);

//    $target_currency = \Drupal::service('commerce_currency_resolver.current_currency')->getCurrency();
//    $amount = \Drupal::service('commerce_currency_resolver.calculator')->priceConversion($amount, $target_currency);

    /** @var ShippingMethodStorage $storage */
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_shipping_method');
    $shippingMethods = $storage->loadMultipleForShipment($shipment);
    $shippingMethodsData = [];

    foreach ($shippingMethods as $shippingMethod){
      $rates = $shippingMethod->getPlugin()->calculateRates($shipment)[0];
      $shippingMethodData = ShippingMethodDataBuilder::create($shippingMethod)->getData();
      if($rates) {
        $shippingMethodData['rate']['amount'] = $rates->getAmount()->getNumber();
        $shippingMethodData['rate']['currency'] = $rates->getAmount()->getCurrencyCode();
      }
      $shippingMethodsData[] = $shippingMethodData;
    }

    $response = [
      'status' => 200,
      'type' => 'Shipping methods',
      'message' => t('Success'),
      'data' => $shippingMethodsData,
    ];
    return new JsonResponse($response, 200);
  }
}
