<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Category;


use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\taxonomy\Entity\Term;

class BrandDataBuilder extends DataBuilder {

  public function __construct(Term $category)
  {
    parent::__construct();

    $brandImage = DataHelper::getImageAbsoluteSrc($category->field_brand_image);
    $logo = DataHelper::getImageAbsoluteSrc($category->field_logo);

    $products = array_keys(\Drupal::entityTypeManager()->getStorage('commerce_product')->loadByProperties(['field_brand' => $category->getName()]));
    $productsVariations = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadByProperties(['field_brand' => $category->id()]);

    foreach ($productsVariations as $variation){
      if(!in_array($productId = (int)$variation->getProductId(), $products) && $variation->status->value !== "0") {
        $products[] = $productId;
      }
    }

    $this->data = [
      'id' => $category->id(),
      'name' => $category->getName(),
      'product_ids' => $products,
      'logo' => $logo,
      'brandImage' => $brandImage
    ];
  }

}
