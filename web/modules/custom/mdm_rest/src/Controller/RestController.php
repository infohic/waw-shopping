<?php

namespace Drupal\mdm_rest\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\Markup;
use Drupal\mdm_rest\DataObject\Payload\PushNotificationMessage\ProductVariationPayload;
use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\mdm_rest\Services\DeviceService;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Class MobileHomeController
 * @package Drupal\mdm_rest\Controller
 */
class RestController extends ControllerBase {

  protected $deviceService;

  public function __construct(){
    $this->deviceService = new DeviceService();
  }

  public function pushProductVariationNotification($productVariationId){

    $productVariation = ProductVariationCustom::load($productVariationId);

    $message = (new ProductVariationPayload($productVariation))->getPayload();

    $response = $this->deviceService->pushNotification($message);

    return ['#markup' => $response];
  }

}
