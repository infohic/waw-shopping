<?php

namespace Drupal\mdm_rest\PaymentApi\Controller;

use Drupal\Core\Url;
use Drupal\mdm_rest\PaymentApi\Services\StripeService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class StripeController
{

  private StripeService $stripeService;

  public function __construct()
  {
    $this->stripeService = new StripeService();
  }

  public function createPaymentIntent(Request $request): JsonResponse
  {
    $payload = json_decode($request->getContent(), TRUE);
    $result = $this->stripeService->createPaymentIntent($payload);
    return new JsonResponse([
      'data' => [
        'paymentIntentId' => $result['id'],
        'paymentIntentClientSecretId' => $result['client_secret'],
        'status' => $result['status'],
        ],
        'message' => t('Success')
      ], 200);
  }

  public function createToken(Request $request): JsonResponse
  {
    $payload = json_decode($request->getContent(), TRUE);
    $result = $this->stripeService->createPaymentIntent($payload);
    return new JsonResponse([
      'data' => [
        'tokenId' => $result['id'],
        'status' => $result['status']
      ],
      'message' => t('Success')
    ], 200);
  }

  public function completePaymentIntent(Request $request): JsonResponse
  {
    $payload = json_decode($request->getContent(), TRUE);
    $result = $this->stripeService->completePaymentIntent($payload);
    return new JsonResponse([
      'data' => [
        'paymentIntentId' => $result['id'],
        'status' => $result['status'],
        ],
      'message' => t('Success')
    ], 200);
  }

}
