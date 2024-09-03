<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Product;


use Drupal\commerce_product\Entity\Product;
use Drupal\Core\Entity\EntityTypeManager;
use Drupal\Core\Url;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class ProductDataBuilder extends DataBuilder
{

  public function __construct(Product $product)
  {
    parent::__construct();
    $categoryIds = $product->field_categories->getString();

    $entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product');

    $relatedProductsQuery = $entity_storage->getQuery()
      ->condition('field_categories', $categoryIds)
      ->condition('status', 1)
      ->condition('product_id', $product->id(), '!=')
      ->range(0, 10)
      ->sort('created', 'DESC')
      ->accessCheck(false);

//    $relatedProductsQuery = \Drupal::entityQuery('commerce_product')
//      ->condition('field_categories', $categoryIds)
//      ->condition('status', 1)
//      ->condition('product_id', $product->id(), '!=')
//      ->range(0, 10)
//      ->sort('created', 'DESC')
//      ->accessCheck(false);

    $variations = $product->getVariations();
    $variationsData = [];

    foreach ($variations as $key => $variation) {
      if ($variation) {
        $variationsData[] = VariationDataBuilder::create($variation)->getData();
      }
    }


    $this->data = [
      'id' => $product->id(),
      'status' => $product->status->getString(),
      'url' =>
        Url::fromRoute('entity.commerce_product.canonical', ['commerce_product' => $product->id()])
        ->setAbsolute(true)
        ->toString(),
      'title' => $product->getTitle(),
      'parentCode' => $product->field_parent_code->getString(),
      'rating' => [
        'score' => $product->overall_rating->score,
        'count' => $product->overall_rating->count
      ],
      'relatedProducts' => array_values($relatedProductsQuery->execute()),
      'variations' => $variationsData
    ];
  }

}
