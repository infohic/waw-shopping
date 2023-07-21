<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Product;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product_review\Entity\ProductReview;
use Drupal\commerce_product_review\ProductReviewManager;
use Drupal\mdm_rest\Helpers\DataBuilder\Product\ProductDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "add_product_review",
 *   label = @Translation("Add product review"),
 *   uri_paths = {
 *     "create" = "/api/v1/add-product-review"
 *   }
 * )
 */
class AddProductReview extends ResourceBase
{

  /**
   * Responds to POST requests.
   *
   * Returns a list of bundles for specified entity.
   *
   * @return JsonResponse Throws exception expected.
   * Throws exception expected.
   */
  public function post($data): JsonResponse
  {
    $product = Product::load($data['productId']);

    ProductReview::create([
      'product_id' => $product->id(),
      'description' => $data['description'],
      'rating_value' => $data['ratingScore'],
      'title' => 'Review for ' . $product->getTitle(),
      'type' => 'default',
    ])->save();

    /** @var ProductReviewManager $productReviewManager */
    $productReviewManager = \Drupal::service('commerce_product_review.product_review_manager');

    $productReviewManager->updateOverallRating($product);
    $product->save();

    $response = [
      'status' => 200,
      'type' => 'Add product review',
      'message' => t('Success'),
      'data' => ProductDataBuilder::create($product)->getData(),
    ];
    return new JsonResponse($response, 200);
  }
}
