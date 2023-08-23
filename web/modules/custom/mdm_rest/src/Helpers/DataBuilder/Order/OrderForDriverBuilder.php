<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal;
use Drupal\commerce_order\AdjustmentTransformer;
use Drupal\commerce_order\Entity\Order;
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

    $this->data['shipmentState'] = $firstShipmentEntity->getState()->value;
    $this->data['state'] = $order->getState()->getValue()['value'];
    if(!$options['items']) {
      unset($this->data['items']);
    }
  }

}
