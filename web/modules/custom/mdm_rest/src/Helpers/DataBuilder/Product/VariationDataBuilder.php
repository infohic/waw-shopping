<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Product;


use Drupal;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_store\Entity\Store;
use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Category\CategoryDataBuilder;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;

class VariationDataBuilder extends DataBuilder
{

  public function __construct(ProductVariationCustom $variation)
  {
    parent::__construct();
    
    $vocabulary = Vocabulary::load('categories');
    $categories = $variation->field_category->getValue();
    $categoryData = [];
    foreach ($categories as $category_info) {

      $category_exists = \Drupal::entityTypeManager()
        ->getStorage('taxonomy_term')
        ->loadByProperties([
          'tid' => $category_info['target_id'],
          'vid' => $vocabulary->id()
        ]);
      if ($category_exists) {
        $categoryData[] = CategoryDataBuilder::create(Term::load($category_info['target_id']))->getData();
      }
    }

    $adjustment_types = array("promotion" => "promotion");

    $currentUser = \Drupal::currentUser();
    $customerAccount = $currentUser->getAccount();
    $storeId = 1; // Replace with the actual store ID.
    $store = Store::load($storeId);

    $context = New Drupal\commerce\Context($customerAccount ,$store);

    $priceCalculator = \Drupal::service('commerce_order.price_calculator');
    $calculatedPrice = $priceCalculator->calculate($variation, 1, $context, $adjustment_types);
    $originalPrice = $variation->getDiscountedPrice();

    if($variation->getPrice()) {
      $prices[] = [
        'amount' => (float)$variation->getPrice()->getNumber(),
        'newAmount' => (float)$calculatedPrice->getCalculatedPrice()->getNumber(),
        'originalPrice' => (float)$originalPrice,
        'currency' => $variation->getPrice()->getCurrencyCode(),
      ];
//      $prices[] = [
//        'amount' => (float)$variation->price->number * $rates['rates']['USD']['LBP']['value'],
//        'newAmount' => (float)$calculatedPrice->getCalculatedPrice()->getNumber() * $rates['rates']['USD']['LBP']['value'],
//        'originalPrice' => (float)$originalPrice * $rates['rates']['USD']['LBP']['value'],
//        'currency' => 'LBP',
//      ];
    }

    $this->data = [
      'id' => $variation->id(),
      'status' => $variation->isPublished() ? '1' : '0',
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
      'scent' => [
        'name' => $variation->getScentName(),
        'image' => $variation->getScentImage()
      ],
      'price' => $prices ?? [],
      'categories' => $categoryData,
      'saleMessage' => $variation->getSaleMessage(),
      'saleEndDate' => $variation->getPromoEndDate(),
      //etc....
    ];
  }

}
