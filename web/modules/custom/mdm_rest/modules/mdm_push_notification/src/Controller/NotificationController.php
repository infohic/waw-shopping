<?php

namespace Drupal\mdm_push_notification\Controller;

use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\mdm_device\Services\DeviceService;
use Drupal\mdm_push_notification\DataObject\Payload\CategoryPayload;
use Drupal\mdm_push_notification\DataObject\Payload\GeneralPayload;
use Drupal\mdm_push_notification\DataObject\Payload\ProductVariationPayload;
use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\taxonomy\Entity\Term;
use Laminas\Diactoros\Response\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class NotificationController extends ControllerBase
{

  protected DeviceService $deviceService;

  public function __construct()
  {
    $this->deviceService = new DeviceService();
  }

  public function pushNotification(Request $request, $type)
  {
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
//        $additionalData['categoryName'] = Term::load($categoryId)->label();

        $query = \Drupal::entityQuery('commerce_product_variation')
          ->condition('field_category', $categoryId)
          ->condition('status', 1)
          ->accessCheck(false);
        $variationIds = $query->execute();
        $variations = ProductVariation::loadMultiple($variationIds);
        $productIds = [];
        foreach ($variations as $variation) {
          $productIds[] = $variation->get('product_id')->getString();
          $productIds = array_unique($productIds);
        }
        $additionalData['products'] = $productIds;
      }
      if ($brandId !== "") {
        $additionalData['type'] = 'brand';
        $additionalData['brandId'] = $brandId;
//        $additionalData['brandName'] = Term::load($brandId)->label();

        $query = \Drupal::entityQuery('commerce_product_variation')
          ->condition('field_brand', $brandId)
          ->condition('status', 1)
          ->accessCheck(false);
        $variationIds = $query->execute();
        $variations = ProductVariation::loadMultiple($variationIds);
        $productIds = [];
        foreach ($variations as $variation) {
          $productIds[] = $variation->get('product_id')->getString();
          $productIds = array_unique($productIds);
        }
        $additionalData['products'] = $productIds;
      }
      if ($productId !== "") {
        $additionalData['type'] = 'productVariation';
        $additionalData['productId'] = $productId;
      }

      $response = $this->deviceService->pushNotification($message, $additionalData);
    }

//    if ($type === 'category') {
//      $category = Term::load($data['id']);
//      $message = (new CategoryPayload($category))->getPayload();
//      $additionalData = $message;
//      $additionalData['type'] = $type;
//      $additionalData['categoryId'] = $category->id();
//
//      $query = \Drupal::entityQuery('commerce_product_variation')
//        ->condition('field_category', $category->id())
//        ->condition('status', 1)
//        ->accessCheck(false);
//      $variationIds = $query->execute();
//      $variations = ProductVariation::loadMultiple($variationIds);
//      $productIds = [];
//      foreach ($variations as $variation) {
//        $productIds[] = $variation->get('product_id')->getString();
//        $productIds = array_unique($productIds);
//      }
//      $additionalData['products'] = $productIds;
//
//      $response = $this->deviceService->pushNotification($message, $additionalData);
//    }
//
//    if ($type === 'productVariation') {
//      $productVariation = ProductVariationCustom::load($data['id']);
//      $message = (new ProductVariationPayload($productVariation))->getPayload();
//      $additionalData = $message;
//      $additionalData['type'] = $type;
//      $additionalData['productId'] = $productVariation->getProductId();
//      $response = $this->deviceService->pushNotification($message, $additionalData);
//    }

    return new JsonResponse($response, 200);
  }

  public function notificationsPage()
  {
    $database = \Drupal::database();
    $notifications = [];

    //TODO General notification builder
    $notifications['general'] = [
      'title' => 'General notification',
      'notifyUrl' => Url::fromRoute('mdm_push_notification.push_product_variation_notification', ['type' => 'general'])->toString()
    ];


//    //TODO Product variations notification builder
//    $results = $database->select('commerce_product_variation_field_data', 'pv')
//      ->fields('pv', ['variation_id'])
//      ->condition('status', '1')
//      ->orderBy('changed', 'DESC')
//      ->execute()
//      ->fetchAll();
//    $variations = [];
//    foreach ($results as $result) {
//      $variation = ProductVariation::load($result->variation_id);
//      if ($variation !== NULL) {
//
//        $variations[] = [
//          'name' => $variation->getTitle(),
//          'id' => $variation->id(),
//          'changed' => $variation->getChangedTime(),
//          'link' =>
//            Url::fromRoute('entity.commerce_product.canonical', ['commerce_product' => $variation->getProductId()])->toString() . "?v=" . $variation->id(),
//        ];
//      }
//    }
//    $notifications['productVariations'] = [
//      'title' => 'Product Variations Notification',
//      'items' => $variations,
//      'notifyUrl' => Url::fromRoute('mdm_push_notification.push_product_variation_notification', ['type' => 'productVariation'])->toString()
//    ];
//
//
//    //TODO Categories notification builder
//    $results = $database->select('taxonomy_term_field_data', 'tfd')
//      ->fields('tfd', ['tid'])
//      ->condition('status', '1')
//      ->condition('vid', 'categories')
//      ->orderBy('changed', 'DESC')
//      ->execute()
//      ->fetchAll();
//    $productTerms = [];
//    foreach ($results as $result) {
//      $term = Term::load($result->tid);
//      $productTerms[] = [
//        'name' => $term->getName(),
//        'id' => $term->id(),
//        'changed' => $term->getChangedTime()
//      ];
//    }
//
//    $notifications['categories'] = [
//      'title' => 'Categories Notification',
//      'items' => $productTerms,
//      'notifyUrl' => Url::fromRoute('mdm_push_notification.push_product_variation_notification', ['type' => 'category'])->toString()
//    ];

    return [
      '#theme' => 'push_notifications',
      '#notifications' => $notifications
    ];
  }


}
