<?php

namespace Drupal\waw_build_box\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\waw_build_box\Service\BuildBoxCatalogBuilder;
use Drupal\waw_build_box\Service\BuildBoxCartManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class BuildBoxApiController extends ControllerBase {

  public function __construct(
    protected BuildBoxCatalogBuilder $catalogBuilder,
    protected BuildBoxCartManager $cartManager,
  ) {}

  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('waw_build_box.catalog_builder'),
      $container->get('waw_build_box.cart_manager'),
    );
  }

  public function catalog(): JsonResponse {
    try {
      return new JsonResponse($this->catalogBuilder->build());
    }
    catch (\Throwable $e) {
      return new JsonResponse([
        'status' => 'error',
        'message' => $e->getMessage(),
      ], 500);
    }
  }

  public function submit(Request $request): JsonResponse {
    $raw = $request->getContent();
    $payload = json_decode($raw, TRUE);
    if (JSON_ERROR_NONE !== json_last_error()) {
      return new JsonResponse([
        'status' => 'error',
        'message' => 'Invalid JSON payload.',
      ], 400);
    }
    $payload = $payload ?? [];
    try {
      $result = $this->cartManager->addBuildToCart($payload);
    }
    catch (\Throwable $e) {
      return new JsonResponse([
        'status' => 'error',
        'message' => $e->getMessage(),
      ], 500);
    }
    return new JsonResponse($result, $result['status'] === 'ok' ? 200 : 422);
  }

}
