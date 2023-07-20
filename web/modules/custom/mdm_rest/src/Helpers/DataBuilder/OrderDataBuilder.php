<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\commerce_shipping\OrderShipmentSummary;
use Drupal\Core\Field\Plugin\Field\FieldType\EntityReferenceItem;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class OrderDataBuilder extends DataBuilder
{

  public function __construct(Order $order, $asCartOrder = true)
  {
    parent::__construct();
    $dateFormatter = Drupal::service('date.formatter');

    $orderItems = [];
    foreach ($order->getItems() as $item) {
      $orderItems[] = OrderItemDataBuilder::create($item, TRUE)->getData();
    }

    $coupons = [];
    foreach ($order->coupons as $coupon) {
      $coupon = Coupon::load($coupon->target_id);
      $coupons[] = CouponDataBuilder::create($coupon)->getData();
    }

    $adjustments = $order->collectAdjustments();
    if ($adjustments) {
      $adjustment_transformer = \Drupal::service('commerce_order.adjustment_transformer');
      $adjustments = $adjustment_transformer->combineAdjustments($adjustments);
      $adjustments = $adjustment_transformer->roundAdjustments($adjustments);
      foreach ($adjustments as $adjustment) {
        if ($adjustment->isIncluded()) {
          $discountAmount = $discountAmount ? $discountAmount->subtract($adjustment->getAmount()) : $adjustment->getAmount();
        }
      }
    }

    /** @var EntityReferenceItem $firstShipment */
    $firstShipment = $order->shipments->first();
    $firstShipmentEntity = $firstShipment->entity;

    $this->data = [
      'id' => $order->id(),
      'orderNumber' => $order->getOrderNumber(),
      'totalAmount' => (float)$order->getTotalPrice()->getNumber(),
      'paidAmount' => (float)$order->getTotalPrice()->getNumber(),
      'subtotalAmount' => (float)$order->getSubtotalPrice()->getNumber(),
      'discountAmount' => $discountAmount ? (float)$discountAmount->getNumber() : 0,
      'currency' => $order->getTotalPrice()->getCurrencyCode(),
      'customerEmail' => $order->getCustomer()->getEmail(),
      'email' => $order->getEmail(),
      'placed' => $order->placed->value ? $dateFormatter->format($order->placed->value, 'short') : null,
      'completed' => $order->completed->value ? $dateFormatter->format($order->completed->value, 'short') : null,
      'shippingAmount' => (float)$firstShipmentEntity->amount->number,
      'state' => $order->state->value,
      'coupons' => $coupons,
      'items' => $orderItems,
    ];

    if (!$asCartOrder) {
      $this->data['billingInfo'] = BillingInfoDataBuilder::create($order)->getData();
      if ($firstShipmentEntity) {
        $this->data['shippingInfo'] = ShippingInfoDataBuilder::create($firstShipmentEntity)->getData();
      }
    }

  }

}
