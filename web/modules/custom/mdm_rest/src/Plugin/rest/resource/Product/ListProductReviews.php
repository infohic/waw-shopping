<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Product;

use Drupal\commerce_product_review\Entity\ProductReview;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a resource to get product review.
 *
 * @RestResource(
 *   id = "product_reviews_resource",
 *   label = @Translation("List product reviews"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/reviews/{product_id}"
 *   }
 * )
 */
class ListProductReviews extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get($product_id)
  {
   $data = [];
   $query = \Drupal::entityQuery('commerce_product_review')
      ->condition('product_id', $product_id)
      ->condition('status', 1)
      ->accessCheck(false);
   $ids = $query->execute();
   if (!empty($ids)) {
     $reviews = ProductReview::loadMultiple($ids);
     $reviews = array_values($reviews);
     foreach ($reviews as $key => $review) {
       $data[$key]['review_id'] = $review->id();

       $data[$key]['created'] = \Drupal::service('date.formatter')->format($review->getCreatedTime(), 'html_date');

       $data[$key]['author']['id'] = $review->getOwnerId();
       $data[$key]['author']['name'] = $review->getOwner()->getDisplayName();

       $data[$key]['rate'] = $review->getRatingValue();

       $data[$key]['body'] = trim(preg_replace('/\s+/', ' ', strip_tags($review->getDescription())));
     }
   }

   $response = [
      'status' => 200,
      'type' => 'Product Reviews',
      'message' => t('Success'),
      'data' => $data,
    ];
   $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
