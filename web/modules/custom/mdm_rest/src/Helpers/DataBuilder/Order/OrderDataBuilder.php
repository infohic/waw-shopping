<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal;
use Drupal\commerce_order\AdjustmentTransformer;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\commerce_shipping\ShippingMethodStorage;
use Drupal\Core\Field\Plugin\Field\FieldType\EntityReferenceItem;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\OrderHelper;

class OrderDataBuilder extends DataBuilder
{

  public function __construct(Order $order, $asCartOrder = true)
  {
    parent::__construct();
    $dateFormatter = Drupal::service('date.formatter');

    $orderItems = [];
    if (!empty($order->getItems())) {

      /** @var OrderItem $item */
      foreach ($order->getItems() as $item) {
        /** @var ProductVariation $productVariation */
        $productVariation = $item->getPurchasedEntity();
        if ($productVariation && $productVariation->getProductId()) {
          $orderItems[] = OrderItemDataBuilder::create($item, TRUE)->getData();
        }
      }
    }

    $coupons = [];
    foreach ($order->coupons as $coupon) {
      $coupon = Coupon::load($coupon->target_id);
      $coupons[] = CouponDataBuilder::create($coupon)->getData();
    }

    $adjustments = $order->collectAdjustments();
    if ($adjustments) {
      /** @var AdjustmentTransformer $adjustment_transformer */
      $adjustment_transformer = \Drupal::service('commerce_order.adjustment_transformer');
      $adjustments = $adjustment_transformer->combineAdjustments($adjustments);
      $adjustments = $adjustment_transformer->roundAdjustments($adjustments);
      $taxAmount = null;
      $discountAmount = null;

      foreach ($adjustments as $adjustment) {
        if ($adjustment->getType() == 'tax') {
          $taxAmount = $taxAmount ? $taxAmount->subtract($adjustment->getAmount()) : $adjustment->getAmount();
        }
        if ($adjustment->getType() == 'promotion') {
          $discountAmount = $discountAmount ? $discountAmount->subtract($adjustment->getAmount()) : $adjustment->getAmount();
        }
      }
    }

    /** @var EntityReferenceItem $firstShipment */
    $firstShipment = $order->shipments->first();
    $firstShipmentEntity = $firstShipment ? $firstShipment->entity : null;

    $this->data = [
      'id' => $order->id(),
      'orderNumber' => $order->getOrderNumber(),
      'totalAmount' => $order->getTotalPrice() ? (float)$order->getTotalPrice()->getNumber() : null,
      'paidAmount' => $order->getTotalPaid() ? (float)$order->getTotalPaid()->getNumber() : null,
      'subtotalAmount' => $order->getSubtotalPrice() ? (float)$order->getSubtotalPrice()->getNumber() : null,
      'discountAmount' => $discountAmount ? (float)$discountAmount->getNumber() : 0,
      'taxAmount' => $taxAmount ? (float)$taxAmount->getNumber() : 0,
      'currency' => $order->getTotalPrice() ? $order->getTotalPrice()->getCurrencyCode() : null,
      'customerEmail' => $order->getCustomer()->getEmail(),
      'email' => $order->getEmail(),
      'placed' => $order->placed->value ? $dateFormatter->format($order->placed->value, 'short') : null,
      'completed' => $order->completed->value ? $dateFormatter->format($order->completed->value, 'short') : null,
      'shippingAmount' => (float)$firstShipmentEntity->amount->number,
      'state' => $order->state->value,
      'coupons' => $coupons,
      'items' => $orderItems,
    ];

    $shipments = $order->get('shipments')->referencedEntities();

    foreach ($shipments as $shipment) {
      if (!$shipment->getShippingMethod()) {
        /** @var ShippingMethodStorage $storage */
        $storage = \Drupal::entityTypeManager()->getStorage('commerce_shipping_method');
        $shipping_methods = $storage->loadMultipleForShipment($shipment);

        if (!empty($shipping_methods)) {
          $shipping_method = reset($shipping_methods);
          $shipment->setShippingMethod($shipping_method);
          $shipment->save();

          OrderHelper::recalculateShipping($shipment);
          $order->save();
        }
      }
    }

    $this->data['billingInfo'] = BillingInfoDataBuilder::create($order)->getData();
    if ($firstShipmentEntity) {
      $this->data['shippingInfo'] = ShippingInfoDataBuilder::create($firstShipmentEntity, true)->getData();
    }
  }
}
