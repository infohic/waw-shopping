<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Order;

use Drupal\commerce_order\Entity\Order;
use Drupal\Core\Field\EntityReferenceFieldItemList;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderDataBuilder;
use Drupal\mdm_rest\Helpers\OrderHelper;
use Drupal\mdm_rest\Helpers\UserHelper;
use Drupal\profile\Entity\Profile;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "update_shipping_method",
 *   label = @Translation("Update shipping method"),
 *   uri_paths = {
 *     "create" = "/api/v1/update-shipping-method"
 *   }
 * )
 */
class SetShippingMethodResource extends ResourceBase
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
    $shippingMethodId = $data['shippingMethodId'];

    /** @var EntityReferenceFieldItemList $firstShipment */
    $firstShipment = $order->shipments->first();

    $profiles = UserHelper::findProfilesByShipping($firstShipment->entity);
    if ($profiles) {
      $profileId = reset($profiles)->id();
    }

    $shipment = OrderHelper::prepareOrderForPaymentProcess($order, $profileId);

    OrderHelper::recalculateShipping($shipment, $shippingMethodId);
    $order = Order::load($order->id()); // Reload order before saving
    $order->save();

    $firstShipment->entity->save();

    $order = Order::load($order->id()); // Reload order again
    $order->save();

    $response = [
      'status' => 200,
      'type' => 'Update shipping method',
      'message' => t('Success'),
      'data' => OrderDataBuilder::create($order, false)->getData(),
    ];
    return new JsonResponse($response, 200);
  }
}
