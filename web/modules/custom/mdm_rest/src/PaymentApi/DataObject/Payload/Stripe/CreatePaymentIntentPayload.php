<?php

namespace Drupal\mdm_rest\PaymentApi\DataObject\Payload\Stripe;


use Drupal\mdm_rest\PaymentApi\Repository\OrderRepository;

class CreatePaymentIntentPayload {

  protected $payload;

  public function __construct($givenPayload, OrderRepository $orderRepo = null){

    $givenPayload['capture_method'] = 'manual';
    $givenPayload['payment_method_options'] = [
      'card' => [
        'request_three_d_secure' => 'any',
      ],
    ];
    $givenPayload['payment_method'] = $givenPayload['paymentMethod'];
    unset($givenPayload['paymentMethod']);
    unset($givenPayload['orderId']);
    $givenPayload['amount'] = $orderRepo->getAmountInCents();
    $givenPayload['currency'] = $orderRepo->getCurrency();
    $this->payload = $givenPayload;
  }

  public function getPayload(){
    return $this->payload;
  }

}
