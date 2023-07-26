<?php

namespace Drupal\mdm_rest\PaymentApi\Controller;

use Drupal\mdm_rest\PaymentApi\Services\PaypalService;
use Drupal\mdm_rest\PaymentApi\Services\StripeService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class PaypalController
{

  protected PaypalService $paypalService;

  public function __construct()
  {
    $this->paypalService = new PaypalService();
  }

  public function createOrder(Request $request): JsonResponse
  {
    $payload = json_decode($request->getContent(), TRUE);
    return new JsonResponse(['data' => [
      'paypalOrderId' => $this->paypalService->createOrder($payload)
    ]], 201);
  }

  public function captureOrder(Request $request): JsonResponse
  {
    $payload = json_decode($request->getContent(), TRUE);
    return new JsonResponse(['data' => [
      'status' => $this->paypalService->captureOrder($payload['paypalOrderId'])
    ]]);
  }

  public function getToken(): JsonResponse
  {
    $token = $this->paypalService->getToken();
    return new JsonResponse(['data' => [
      'token' => $token
    ]]);
  }

}
