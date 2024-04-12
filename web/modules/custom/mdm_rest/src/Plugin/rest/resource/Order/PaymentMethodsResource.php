<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Order;


use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\PaymentGatewayDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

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
    unset($paymentGateways['stripe']);

    $orderId = \Drupal::request()->query->get('orderId');
    $order = Order::load($orderId);

    $data = [];
    if (!empty($order)) {
      foreach ($paymentGateways as $name => $gateway) {
        if ($gateway->applies($order)) {
          $data[] = PaymentGatewayDataBuilder::create($gateway)->getData();
        }
      }
    } else {
      foreach ($paymentGateways as $name => $gateway) {
        $data[] = PaymentGatewayDataBuilder::create($gateway)->getData();
      }
    }



    $response = [
      'message' => t('Success'),
      'data' => $data,
    ];
    return new JsonResponse($response, 200);
  }
}
