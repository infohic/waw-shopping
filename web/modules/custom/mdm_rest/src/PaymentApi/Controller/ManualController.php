<?php

namespace Drupal\mdm_rest\PaymentApi\Controller;

use Drupal\mdm_rest\PaymentApi\Services\ManualService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class ManualController
{

  protected ManualService $manualService;

  public function __construct()
  {
    $this->manualService = new ManualService();
  }

  public function startPendingOrder(Request $request): JsonResponse
  {
    $payload = json_decode($request->getContent(), TRUE);
    $result = $this->manualService->startPendingOrder($payload);
    return new JsonResponse([
      'data' => $result,
      'message' => t('Success')
    ], 200);
  }

}
