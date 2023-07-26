<?php

namespace Drupal\mdm_rest\PaymentApi\DataObject\Payload\Paypal;


use Drupal\commerce_order\Entity\Order;
use Drupal\mdm_rest\PaymentApi\Repository\OrderRepository;

class CreateOrderPayload {

  protected $payload;

  public function __construct($givenPayload, OrderRepository $orderRepo = null){
    $payload['intent'] = "CAPTURE";
    $payload['purchase_units'][] = [
      'reference_id' => $orderRepo->getId(),
      'amount' => [
        'value' => (string)$orderRepo->getAmount(),
        'currency_code' => $orderRepo->getCurrency()
      ]
    ];
    $payload['payer']['name']['given_name'] = $orderRepo->getShippingCustomerFirstName();
    $payload['payer']['name']['surname'] = $orderRepo->getShippingCustomerLastName();
    $payload['payer']['address']['address_line_1'] = $orderRepo->getShippingAddress1();
    $payload['payer']['address']['admin_area_2'] = $orderRepo->getShippingCity();
    $payload['payer']['address']['postal_code'] = $orderRepo->getShippingPostCode() ?? "e1 6an"; //TODO check post code
    $payload['payer']['address']['country_code'] = $orderRepo->getShippingCountry();
    $payload['payer']['phone']['phone_number']['national_number'] = $orderRepo->getShippingPhone();
    $payload['payer']['email_address'] = $orderRepo->getEmail();
    $payload['application_context']['shipping_preference'] = 'NO_SHIPPING'; //TODO check this one
    $this->payload = $payload;
  }

  public function getPayload(){
    return $this->payload;
  }

}
