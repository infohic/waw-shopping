<?php

namespace Drupal\mdm_push_notification\Controller;

use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\mdm_device\Services\DeviceService;
use Drupal\mdm_push_notification\DataObject\Payload\GeneralPayload;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class NotificationController extends ControllerBase {

  /**
   * The device service.
   *
   * @var \Drupal\mdm_device\Services\DeviceService
   */
  protected DeviceService $deviceService;

  /**
   * Constructs a NotificationController object.
   *
   * @param \Drupal\mdm_device\Services\DeviceService $deviceService
   *   The device service.
   */
  public function __construct(DeviceService $deviceService) {
    $this->deviceService = $deviceService;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('mdm_device.device_service')
    );
  }

  public function pushNotification(Request $request, $type)
  {
    $productsLimit = 100;
    $data = json_decode($request->getContent(), TRUE);

    if ($type === 'general') {
      $message = (new GeneralPayload($data))->getPayload();
      $additionalData = $message;
      $additionalData['type'] = $type;
      $categoryId = $data['selectedCategory'];
      $brandId = $data['selectedBrand'];
      $productId = $data['selectedProduct'];
      if ($categoryId !== "") {
        $additionalData['type'] = 'category';
        $additionalData['categoryId'] = $categoryId;

        $query = \Drupal::entityQuery('commerce_product_variation')
          ->accessCheck(FALSE)
          ->condition('field_category', $categoryId)
          ->condition('status', 1)
          ->sort('changed' , 'DESC')
          ->accessCheck(false);
        $variationIds = $query->execute();
        $variations = ProductVariation::loadMultiple(array_slice($variationIds, 0, $productsLimit));
        $productIds = [];
        foreach ($variations as $variation) {
          $productIds[] = $variation->get('product_id')->getString();
          $productIds = array_unique($productIds);
        }
        $productIds = implode(',', $productIds);
        $additionalData['products'] = $productIds;
      }
      if ($brandId !== "") {
        $additionalData['type'] = 'brand';
        $additionalData['brandId'] = $brandId;

        $query = \Drupal::entityQuery('commerce_product_variation')
          ->accessCheck(FALSE)
          ->condition('field_brand', $brandId)
          ->condition('status', 1)
          ->sort('changed' , 'DESC')
          ->accessCheck(false);
        $variationIds = $query->execute();
        $variations = ProductVariation::loadMultiple(array_slice($variationIds, 0, $productsLimit));
        $productIds = [];
        foreach ($variations as $variation) {
          $productIds[] = $variation->get('product_id')->getString();
          $productIds = array_unique($productIds);
        }
        $productIds = implode(',', $productIds);
        $additionalData['products'] = $productIds;
      }
      if ($productId !== "") {
        $additionalData['type'] = 'productVariation';
        $additionalData['productId'] = $productId;
      }

      $response = $this->deviceService->pushNotification($message, $additionalData);
    }


    return new JsonResponse($response, 200);
  }

  public function notificationsPage()
  {
    $notifications = [];

    //TODO General notification builder
    $notifications['general'] = [
      'title' => 'General notification',
      'notifyUrl' => Url::fromRoute('mdm_push_notification.push_product_variation_notification', ['type' => 'general'])->toString()
    ];

    return [
      '#theme' => 'push_notifications',
      '#notifications' => $notifications
    ];
  }


}
