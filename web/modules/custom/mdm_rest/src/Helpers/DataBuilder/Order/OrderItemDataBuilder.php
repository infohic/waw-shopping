<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_product\Entity\Product;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Product\VariationDataBuilder;

class OrderItemDataBuilder extends DataBuilder {

  public function __construct(OrderItem $orderItem, $withVariation = false)
  {
    parent::__construct();

    $productId = $orderItem->getPurchasedEntity()->product_id->target_id;
    $product = Product::load($productId);

    $category_id = $product->field_categories->getString();

    $entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product');

    $relatedProductsQuery = $entity_storage->getQuery()
      ->condition('field_categories', $category_id)
      ->condition('status', 1)
      ->condition('product_id', $product->id(), '!=')
      ->range(0, 10)
      ->sort('created', 'DESC')
      ->accessCheck(false);

    $this->data = [
      'id' => $orderItem->id(),
      'productId' => $orderItem->getPurchasedEntity()->getProductId(),
      'title' => $orderItem->getTitle(),
      'quantity' => (int)$orderItem->getQuantity(),
      'unitPrice' => (float)$orderItem->getUnitPrice()->getNumber(),
      'parentCode' => $product->field_parent_code->getString(),
      'rating' => [
        'score' => $product->overall_rating->score,
        'count' => $product->overall_rating->count
      ],
      'relatedProducts' => array_values($relatedProductsQuery->execute()),
    ];

    if($withVariation){
      $variationData = VariationDataBuilder::create($orderItem->getPurchasedEntity())->getData();
      $this->data['variation'] = $variationData;
    }

  }

}
