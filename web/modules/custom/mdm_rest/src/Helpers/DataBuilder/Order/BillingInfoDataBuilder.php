<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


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

    if($billingAddress) {
      $profiles = \Drupal::entityTypeManager()->getStorage('profile')->loadByProperties([
        'address' => $billingAddress,
      ]);
      if($profiles) {
        $id = reset($profiles)->id();
      }
    }
    $this->data = [
      'addressBookId' => $id ?? null
    ];
  }

}
