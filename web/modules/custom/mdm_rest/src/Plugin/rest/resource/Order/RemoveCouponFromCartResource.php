<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Order;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product_review\Entity\ProductReview;
use Drupal\commerce_product_review\ProductReviewManager;
use Drupal\mdm_rest\Helpers\DataBuilder\User\CartDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "remove_coupon_from_cart",
 *   label = @Translation("Remove coupon from cart"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/cart-remove-coupon/{coupon_id}"
 *   }
 * )
 */
class RemoveCouponFromCartResource extends ResourceBase
{

  /**
   * Responds to DELETE requests.
   *
   * Returns a list of bundles for specified entity.
   *
   * @return JsonResponse Throws exception expected.
   * Throws exception expected.
   */
  public function delete($coupon_id): JsonResponse
  {
    $entityManager = \Drupal::entityTypeManager();
    $user = User::load(\Drupal::currentUser()->id());
    $storeDefault = $entityManager->getStorage('commerce_store')->loadDefault();
    $cartProvider = \Drupal::service('commerce_cart.cart_provider');
    /** @var Order $cart */
    $cart = $cartProvider->getCart('default', $storeDefault, $user);
    if ($cart->cart->value) {
      $coupons = $cart->get('coupons');

      foreach ($coupons as $index => $coupon){
        if($coupon->entity->id() == $coupon_id){
          $cart->get('coupons')->removeItem($index);
          $cart->save();
        }
      }
    }

    $response = [
      'status' => 200,
      'type' => 'Remove coupon from cart',
      'message' => t('Success'),
      'data' => CartDataBuilder::create()->getData(),
    ];

    return (new JsonResponse($response, 200));
  }
}
