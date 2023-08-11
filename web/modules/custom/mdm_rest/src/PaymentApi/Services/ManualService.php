<?php

namespace Drupal\mdm_rest\PaymentApi\Services;

use Drupal\mdm_rest\Repository\OrderRepository;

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
