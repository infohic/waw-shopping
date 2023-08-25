<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal;
use Drupal\commerce_order\AdjustmentTransformer;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_payment\Entity\Payment;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\Core\Field\Plugin\Field\FieldType\EntityReferenceItem;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class OrderForDriverBuilder extends OrderDataBuilder
{

  public function __construct(Order $order, $options = ['items' => true])
  {
    parent::__construct($order, FALSE);
    /** @var EntityReferenceItem $firstShipment */
    $firstShipment = $order->shipments->first();
    $firstShipmentEntity = $firstShipment->entity;

    $this->data['shipmentState'] = $firstShipmentEntity?->getState()->value;
    $payments = \Drupal::entityTypeManager()->getStorage('commerce_payment')->loadByProperties(['order_id' => $order->id()]);

    $firstPayment = reset($payments);

    /** @var PaymentGateway $paymentGateway */
    $paymentGateway = $firstPayment->payment_gateway->entity;

    $this->data['state'] = $order->getState()->getValue()['value'];
    $this->data['paymentGateway'] = $paymentGateway?->getPluginConfiguration()['display_label'];
    if(!$options['items']) {
      unset($this->data['items']);
    }
  }

}
