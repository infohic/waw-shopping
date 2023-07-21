<?php

namespace Drupal\mdm_rest\PaymentApi\Services;

use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\mdm_rest\PaymentApi\DataObject\Payload\Stripe\CreatePaymentIntentPayload;
use Drupal\mdm_rest\PaymentApi\Repository\OrderRepository;
use GuzzleHttp\Client;

class ManualService
{
  public function __construct()
  {
  }

  public function startPendingOrder($payload){
    $orderRepo = new OrderRepository($payload['orderId']);
    $orderRepo->startPendingOrderManual();
    return ['orderId' => $orderRepo->getId()];
  }

}
