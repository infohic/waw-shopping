<?php

namespace Drupal\mdm_rest\PaymentApi\DataObject\Payload\Paypal;


use Drupal\commerce_order\Entity\Order;
use Drupal\mdm_rest\PaymentApi\Repository\OrderRepository;

class CreateOrderPayload {

  protected $payload;

  public function __construct($givenPayload, OrderRepository $orderRepo = null){
    $payload['intent'] = "CAPTURE";
    $payload['purchase_units']['reference_id'] = $orderRepo->getId();
    $payload['purchase_units']['amount']['value'] = $orderRepo->getAmount();
    $payload['purchase_units']['amount']['currency_code'] = $orderRepo->getCurrency();
    $payload['payer']['name']['given_name'] = $orderRepo->getCustomerFirstName();
    $payload['payer']['name']['surname'] = $orderRepo->getCustomerLastName();
    $payload['payer']['address']['address_line_1'] = $orderRepo->getAddress1();
    $payload['payer']['address']['admin_area_2'] = $orderRepo->getCity();
    $payload['payer']['address']['postal_code'] = $orderRepo->getPostCode() ?? "e1 6an"; //TODO check post code
    $payload['payer']['address']['country_code'] = $orderRepo->getCountry();
//    $payload['payer']['phone']['phone_number']['national_number'] = $orderRepo->getPhone();
    $payload['payer']['email_address'] = $orderRepo->getEmail();
    $payload['application_context']['shipping_preference'] = 'NO_SHIPPING'; //TODO check this one
    $this->payload = $payload;
  }

  public function getPayload(){
    return $this->payload;
  }

}
