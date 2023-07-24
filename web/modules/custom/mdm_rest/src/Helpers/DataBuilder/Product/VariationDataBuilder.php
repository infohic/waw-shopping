<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Product;


use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Category\CategoryDataBuilder;
use Drupal\taxonomy\Entity\Term;

class VariationDataBuilder extends DataBuilder
{

  public function __construct(ProductVariationCustom $variation)
  {
    parent::__construct();

    $categories = $variation->field_category->getValue();
    $categoryData = [];
    foreach ($categories as $category_info) {
      $categoryData[] = CategoryDataBuilder::create(Term::load($category_info['target_id']))->getData();
    }

    $rates = \Drupal::configFactory()->getEditable('commerce_exchanger.latest_exchange_rates.default')->getRawData();

    if($variation->getPrice()) {
      $prices[] = [
        'amount' => (float)$variation->getPrice()->getNumber(),
        'currency' => $variation->getPrice()->getCurrencyCode(),
      ];
      $prices[] = [
        'amount' => (float)$variation->price->number * $rates['rates']['USD']['LBP']['value'],
        'currency' => key($rates['rates']['USD']),
      ];
    }

    $this->data = [
      'id' => $variation->id(),
      'sku' => $variation->getSku(),
      'title' => $variation->getTitle(),
      'brandName' => $variation->getManufacturer(),
      'depth' => $variation->getDepth(),
      'ean13' => $variation->getEan13(),
      'height' => $variation->getHeight(),
      'isbn' => $variation->getIsbn(),
      'productType' => $variation->getProductType(),
      'quantity' => (int)$variation->getQuantity(),
      'size' => $variation->getSize(),
      'supplierName' => $variation->getSupplierName(),
      'typeOfProduct' => $variation->getTypeOfProduct(),
      'volume' => $variation->getVolume(),
      'width' => $variation->getWidth(),
      'shortDescription' => $variation->getShortDescription(),
      'description' => $variation->getDescription(),
      'productIngredients' => $variation->getProductIngredients(),
      'countryOfDistribution' => $variation->getCountryOfDistribution(),
      'countryOfOrigin' => $variation->getCountryOfOrigin(),
      'productUse' => $variation->getProductUse(),
      'concern' => $variation->getConcern(),
      'texture' => $variation->getTexture(),
      'image' => $variation->getImageUrl(),
      'gallery' => $variation->getGalleryUrls(),
      'color' => [
        'name' => $variation->getColorName(),
        'code' => $variation->getColorCode()
      ],
      'capacity' => $variation->getCapacity(),
      'price' => $prices ?? [],
      'categories' => $categoryData
      //etc....
    ];
  }

}
