<?php

namespace Drupal\mdm_push_notification\DataObject\Payload;

use Drupal\commerce_product\Entity\Product;
use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\taxonomy\Entity\Term;

class GeneralPayload
{

  protected $payload;

  public function __construct($generalData)
  {
    $categoryId = $generalData['selectedCategory'];
    $brandId = $generalData['selectedBrand'];
    $productId = $generalData['selectedProduct'];
    if ($categoryId !== "") {
      $category = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($categoryId);
      $image = DataHelper::getImageAbsoluteSrc($category->field_image);
    } elseif ($brandId !== "") {
      $brand = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($brandId);
      $image = DataHelper::getImageAbsoluteSrc($brand->field_logo);
    } elseif ($productId !== "") {
      $product = Product::load($productId);
      $defaultVariation = $product->getDefaultVariation();
      $image = DataHelper::getImageAbsoluteSrc($defaultVariation->field_image);
    }

    $payload['title'] = $generalData['title'] ?? "";
//    $payload['subtitle'] = "";

    $payload['body'] = $generalData['description'] ?? "";
//    $payload['click_action'] = "";
//    $payload['action'] = "";
//    $payload['dir'] = "";
//    $payload['badge'] = "";
//    $payload['data'] = "";
//    $payload['vibrate'] = "";
//    $payload['tag'] = "";
//    $payload['requireInteraction'] = "";
//    $payload['renotify'] = "";
//    $payload['lang'] = "";
    $payload['image'] = $image;
    $payload['icon'] =  DataHelper::getAbsoluteUriByPublicUri('themes/custom/maison/images/m_icon.ico');

    $this->payload = $payload;
  }

  public function getPayload()
  {
    return $this->payload;
  }

}
