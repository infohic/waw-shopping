<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\commerce\Context;
use Drupal\commerce_cart\CartManager;
use Drupal\commerce_cart\CartProvider;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_order\Entity\OrderType;
use Drupal\commerce_shipping\Entity\ShippingMethod;
use Drupal\commerce_shipping\Plugin\Commerce\TaxType\Shipping;
use Drupal\commerce_shipping\ShippingMethodStorage;
use Drupal\Core\Field\EntityReferenceFieldItemList;
use Drupal\mdm_rest\Helpers\DataBuilder\ShippingMethodDataBuilder;
use Drupal\mdm_rest\Helpers\OrderHelper;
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

    OrderHelper::prepareOrderForPaymentProcess($order);

//    $target_currency = \Drupal::service('commerce_currency_resolver.current_currency')->getCurrency();
//    $amount = \Drupal::service('commerce_currency_resolver.calculator')->priceConversion($amount, $target_currency);

    /** @var ShippingMethodStorage $storage */
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_shipping_method');
    /** @var EntityReferenceFieldItemList $firstShipment */
    $firstShipment = $order->shipments->first();
    $shippingMethods = $storage->loadMultipleForShipment($firstShipment->entity);
    $shippingMethodsData = [];

    foreach ($shippingMethods as $shippingMethod){
      $rates = $shippingMethod->getPlugin()->calculateRates($firstShipment->entity)[0];
      $shippingMethodData = ShippingMethodDataBuilder::create($shippingMethod)->getData();
      $shippingMethodData['rate']['amount'] = $rates->getAmount()->getNumber();
      $shippingMethodData['rate']['currency'] = $rates->getAmount()->getCurrencyCode();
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
