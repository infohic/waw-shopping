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
    /** @var OrderShipmentSummary $shippingSummary */
    $shippingSummary = Drupal::service('commerce_shipping.order_shipment_summary');
    $orderItems = [];
    foreach ($order->getItems() as $item) {
      $orderItems[] = OrderItemDataBuilder::create($item, TRUE)->getData();
    }

    $coupons = [];
    foreach ($order->coupons as $coupon){
      $coupon = Coupon::load($coupon->target_id);
      $coupons[] = CouponDataBuilder::create($coupon)->getData();
    }

    $billing = $order->getBillingProfile();
    /** @var EntityReferenceItem $firstShipment */
    $firstShipment = $order->shipments->first();

    $firstShipmentEntity = $firstShipment->entity;
//    $shippingProfile = $firstShipmentEntity->getShippingProfile();

    $this->data = [
      'id' => $order->id(),
      'totalAmount' => (float)$order->getTotalPrice()->getNumber(),
      'paidAmount' => (float)$order->getTotalPrice()->getNumber(),
      'currency' => $order->getTotalPrice()->getCurrencyCode(),
      'customerEmail' => $order->getCustomer()->getEmail(),
      'email' => $order->getEmail(),
      'placed' => $order->completed->value ? $dateFormatter->format($order->placed->value, 'short') : null,
      'completed' => $order->completed->value ? $dateFormatter->format($order->completed->value, 'short') : null,
      'shippingAmount' => (float)$firstShipmentEntity->amount->number,
      'state' => $order->getState(),
      'coupons' => $coupons,
      'items' => $orderItems,
    ];

    if(!$asCartOrder){
      if($firstShipmentEntity->shipping_profile->first()) {
        $shippingAddress = $firstShipmentEntity->shipping_profile->first()->entity->address[0];
      }
      $billingAddress = Order::load($order->id())->getBillingProfile()->address[0];
      $shippingMethod = $firstShipmentEntity->shipping_method->first()->entity->plugin->target_plugin_configuration["rate_label"];
      $this->data['billingInfo'] = $billingAddress;
      $this->data['shippingInfo'] = $shippingAddress ?? null;
      $this->data['shippingMethod'] = $shippingMethod;
    }

  }

}
