<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_order\Entity\Order;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class BillingInfoDataBuilder extends DataBuilder {

  public function __construct(Order $order)
  {
    parent::__construct();

    if($order->getBillingProfile()) {
      $billingAddress = $order->getBillingProfile()->address->getValue()[0];
//      $phoneNumber = $order->getBillingProfile()->get('field_phone')->value;
    }


    $this->data = [
      'address' =>  $billingAddress ?? null,
    ];
  }

}
