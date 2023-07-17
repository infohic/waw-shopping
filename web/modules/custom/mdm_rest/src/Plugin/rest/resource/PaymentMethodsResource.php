<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\commerce\Context;
use Drupal\commerce_cart\CartManager;
use Drupal\commerce_cart\CartProvider;
use Drupal\commerce_currency_resolver\EventSubscriber\CurrencyOrderRefresh;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_order\Entity\OrderType;
use Drupal\commerce_order\OrderRefresh;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\commerce_promotion\Entity\Promotion;
use Drupal\mdm_rest\Helpers\DataBuilder\CartDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\OrderDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\PaymentGatewayDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\VariationDataBuilder;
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
 *   id = "payment_methods",
 *   label = @Translation("Payment methods"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/payment-methods"
 *   }
 * )
 */
class PaymentMethodsResource extends ResourceBase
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

    $paymentGateways = PaymentGateway::loadMultiple();
    $data = [];

    foreach ($paymentGateways as $name => $gateway){
      $data[$name] = PaymentGatewayDataBuilder::create($gateway)->getData();
    }


    $response = [
      'message' => t('Success'),
      'data' => $data,
    ];
    return new JsonResponse($response, 200);
  }
}
