<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Order;


use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_store\Entity\Store;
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

    $orderId = \Drupal::request()->query->get('orderId');
    $order = Order::load($orderId);

    $store = Store::load(1);
    $allowedCountries = [];
    if ($store) {
      $allowedCountries = array_column($store->get('shipping_countries')->getValue(), 'value');
    }

    $data = [];
    if (!empty($order) && !empty($allowedCountries)) {
      $shipments = $order->get('shipments')->referencedEntities();
      $shipment = reset($shipments);
      if ($shipment) {
        $address = $shipment->getShippingProfile()->get('address')->getValue();
        $countryCode = $address[0]['country_code'] ?? null;

        if (in_array($countryCode, $allowedCountries)) {
          /** @var $gateway \Drupal\commerce_payment\Entity\PaymentGateway */
          foreach ($paymentGateways as $name => $gateway) {
            if ($gateway->status() === FALSE) {
              continue;
            }
            if ($name === "manual" && $countryCode !== "LB") {
              continue;
            }
            $data[] = PaymentGatewayDataBuilder::create($gateway)->getData();
          }
        }
      }
    }

    $response = [
      'message' => t('Success'),
      'data' => $data,
    ];
    return new JsonResponse($response, 200);
  }
}
