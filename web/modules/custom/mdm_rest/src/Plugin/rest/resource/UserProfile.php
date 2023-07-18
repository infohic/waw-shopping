<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal;
use Drupal\commerce_order\AddressBook;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_product\Entity\Product;
use Drupal\mdm_rest\Helpers\DataBuilder\UserDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;
use Drupal\user\Entity\User;

/**
 * Provides a resource for profile information
 *
 * @RestResource(
 *   id = "user_profile_resource",
 *   label = @Translation("User profile"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/user"
 *   }
 * )
 */
class UserProfile extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $data = [];

    $user = User::load(Drupal::currentUser()->id());

    if (!$user->isAnonymous()) {


      $data = UserDataBuilder::create($user)->getData();
//
//      // User data
//      $data['info']['id'] = $user->id();
//      $data['info']['name'] = $user->getAccountName();
//      $data['info']['email'] = $user->getEmail();
//      $data['info']['phoneNumber'] = $user->field_telephone->getString();
//      $data['info']['dateOfBirth'] = $user->field_date_of_birth->getString();
//      if ($user->get('user_picture')->entity) {
//        $data['info']['picture'] = Drupal::service('file_url_generator')->generateAbsoluteString($user->get('user_picture')->entity->getFileUri());
//      } else {
//        $data['info']['picture'] = "";
//      }
//      $data['info']['agreeToTerms'] = (bool)$user->field_agree->getValue();
//
//      // Newsletter subscription
//      $subscriber = Drupal\simplenews\Entity\Subscriber::loadByUid($user->id());
//      if ($subscriber) {
//        $subscriptions = $subscriber->getSubscribedNewsletterIds();
//        if (empty($subscriptions)) {
//          $data['subscriptions'] = [];
//        } else {
//          foreach ($subscriptions as $key => $subscription) {
//            $data['subscriptions'][$key]['id'] = $subscription;
//            $data['subscriptions'][$key]['status'] = (bool)$subscriber->getSubscription($subscription)->status;
//          }
//        }
//      }
//
//      // Orders
//      $orders = Drupal::entityTypeManager()
//        ->getStorage('commerce_order')
//        ->loadByProperties(['uid' => $user->id()]);
//
//      $orders = array_values($orders);
//
//      foreach ($orders as $n => $order) {
//        // Listing orders without the one referenced to current cart order
//        if (!$order->cart->value) {
//          $shipping = $order->shipments->first()->entity;
//          $shipping_address = $shipping->shipping_profile->first()->entity->address[0];
//          $billing_address = Order::load($order->order_id->value)->getBillingProfile()->address[0];
//
//          foreach ($order->coupons as $i => $coupon) {
//            $couponsIds[$i] = $coupon->target_id;
//            $coupons = Drupal\commerce_promotion\Entity\Coupon::loadMultiple($couponsIds);
//            $coupons = array_values($coupons);
//            foreach ($coupons as $couponData) {
//              $promotion = Drupal\commerce_promotion\Entity\Promotion::load($couponData->getPromotionId());
////              $couponsData[$i]['status'] = (bool) $couponData->status->value;
//              $couponsData[$i]['code'] = $couponData->getCode();
//              $couponsData[$i]['startDate'] = $couponData->start_date->value;
//              $couponsData[$i]['endDate'] = $couponData->end_date->value;
//              $couponsData[$i]['usageLimit'] = $couponData->usage_limit->value;
//              $couponsData[$i]['usageLimitCustomer'] = $couponData->usage_limit_customer->value;
//            }
//          }
//
//          $order_items = Order::load($order->order_id->value)->getItems();
//
//          foreach ($order_items as $order_item) {
//            $item_ids[] = $order_item->order_item_id->getString();
//          }
//          $purchased_products = Drupal\commerce_order\Entity\OrderItem::loadMultiple($item_ids);
//          $purchased_products = array_values($purchased_products);
//          unset($item_ids);
//
//          $data['orders'][$n]['orderId'] = $order->order_id->value;
//          $data['orders'][$n]['orderNumber'] = $order->order_number->value;
//          $data['orders'][$n]['email'] = Order::load($order->order_id->value)->getEmail();
//          $data['orders'][$n]['orderPlaced'] = Drupal::service('date.formatter')->format($order->placed->value, 'short');
//          $data['orders'][$n]['orderCompleted'] = $order->completed->value ? Drupal::service('date.formatter')->format($order->completed->value, 'short') : null;
//          $data['orders'][$n]['orderStatus'] = $order->state->value;
//          $data['orders'][$n]['orderShippingPrice']['number'] = $shipping->amount->number;
//          $data['orders'][$n]['orderShippingPrice']['currency_code'] = $shipping->amount->currency_code;
//          $data['orders'][$n]['orderSubtotalPrice']['number'] = Order::load($order->order_id->value)->getSubtotalPrice()->getNumber();
//          $data['orders'][$n]['orderSubtotalPrice']['currency_code'] = Order::load($order->order_id->value)->getSubtotalPrice()->getCurrencyCode();
//          $data['orders'][$n]['orderTotalPrice']['number'] = Order::load($order->order_id->value)->getTotalPrice()->getNumber();
//          $data['orders'][$n]['orderTotalPrice']['currency_code'] = Order::load($order->order_id->value)->getTotalPrice()->getCurrencyCode();
//          $data['orders'][$n]['orderTotalPaid']['number'] = Order::load($order->order_id->value)->getTotalPaid()->getNumber();
//          $data['orders'][$n]['orderTotalPaid']['currency_code'] = Order::load($order->order_id->value)->getTotalPaid()->getCurrencyCode();
//          $data['orders'][$n]['orderBillingInfo'] = $billing_address;
//          $data['orders'][$n]['orderShippingInfo'] = $shipping_address;
//          $data['orders'][$n]['orderShippingMethod'] = $shipping->shipping_method->first()->entity->plugin->target_plugin_configuration["rate_label"];
//          $data['orders'][$n]['coupons'] = $couponsData;
//
//          foreach ($purchased_products as $i => $purchased_product) {
//            $quantity = $purchased_product->getQuantity();
//            $variatiaon_id = $purchased_product->getPurchasedEntityId();
//            $product_id = $purchased_product->getPurchasedEntity()->product_id->target_id;
//            $product = Product::load($product_id);
//
//            $category_id = $product->field_categories->getString();
//            $related_products_query = \Drupal::entityQuery('commerce_product')
//              ->condition('field_categories', $category_id)
//              ->condition('status', 1)
//              ->range(0, 10)
//              ->sort('created', 'DESC')
//              ->accessCheck(false);
//
//            $data['orders'][$n]['orderItems'][$i]['order_item_id'] = $purchased_product->order_item_id->getString();
//            $data['orders'][$n]['orderItems'][$i]['quantity'] = $quantity;
//            $data['orders'][$n]['orderItems'][$i]['status'] = $product->status->getString();
//            $data['orders'][$n]['orderItems'][$i]['id'] = $product->product_id->getString();
//            $data['orders'][$n]['orderItems'][$i]['title'] = $product->title->getString();
//            $data['orders'][$n]['orderItems'][$i]['parent_code'] = $product->field_parent_code->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['rating']['score'] = $product->overall_rating->score;
//            $data['orders'][$n]['orderItems'][$i]['rating']['count'] = $product->overall_rating->count;
//
//            $data['orders'][$n]['orderItems'][$i]['relatedProducts'] = $related_products_query->execute();
//            // Excluding current product id from related products
//            unset($data['orders'][$n]['orderItems'][$i]['relatedProducts'][$product_id]);
//
//            $data['orders'][$n]['orderItems'][$i]['relatedProducts'] = array_values($data['orders'][$n]['orderItems'][$i]['relatedProducts']);
//
//            // Loading product variation
//            $variation = Drupal\commerce_product\Entity\ProductVariation::load($variatiaon_id);
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['variation_id'] = $variation->id();
//            $data['orders'][$n]['orderItems'][$i]['variation']['title'] = $variation->getTitle();
//            $data['orders'][$n]['orderItems'][$i]['variation']['sku'] = $variation->getSku();
//
//            $categories = $variation->field_category->getValue();
//            foreach ($categories as $count => $category_info) {
//              $category_data[$count]['id'] = $category_info['target_id'];
//              $category_data[$count]['name'] = \Drupal\taxonomy\Entity\Term::load($category_info['target_id'])->get('name')->value;
//            }
//            $data['orders'][$n]['orderItems'][$i]['variation']['categories'] = $category_data;
//            unset($category_data);
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['brand_name'] = $variation->manufacturer->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['depth'] = $variation->depth->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['ean13'] = $variation->ean13->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['height'] = $variation->height->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['isbn'] = $variation->isbn->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['product_type'] = $variation->producttype->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['quantity'] = $variation->quantity->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['size'] = $variation->size->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['supplier_name'] = $variation->suppliername->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['type_of_product'] = $variation->typofpro->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['volume'] = $variation->volume->getString();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['width'] = $variation->width->getString();
//
//            $variation_short_description = $variation->shodes->getValue();
//            $data['orders'][$n]['orderItems'][$i]['variation']['short_description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_short_description[0]['value'])));
//
//            $variation_description = $variation->description->getValue();
//            $data['orders'][$n]['orderItems'][$i]['variation']['description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));
//
//            $variation_ingredients = $variation->productingredients->getValue();
//            $data['orders'][$n]['orderItems'][$i]['variation']['product_ingredients'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_ingredients[0]['value'])));
//
//            if ($variation->hasField('use')) {
//              $variation_use = $variation->use->getValue();
//              $data['orders'][$n]['orderItems'][$i]['variation']['product_use'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_use[0]['value'])));
//            }
//            if ($variation->hasField('concern')) {
//              $variation_concern = $variation->concern->getValue();
//              $data['orders'][$n]['orderItems'][$i]['variation']['concern'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_concern[0]['value'])));
//            }
//            if ($variation->hasField('texture')) {
//              $variation_texture = $variation->texture->getValue();
//              $data['orders'][$n]['orderItems'][$i]['variation']['texture'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_texture[0]['value'])));
//            }
//
//            $variation_country_of_dis = $variation->couofdis->getValue();
//            $data['orders'][$n]['orderItems'][$i]['variation']['country_of_distribution'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_dis[0]['value'])));
//
//            $variation_country_of_or = $variation->couofori->getValue();
//            $data['orders'][$n]['orderItems'][$i]['variation']['country_of_origin'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_or[0]['value'])));
//
////        $collections = $variation->field_collection->getValue();
////        foreach ($collections as $count => $collection_info) {
////          $collection_data[$count]['id'] = $collection_info['target_id'];
////          $collection_data[$count]['name'] = Term::load($collection_info['target_id'])->get('name')->value;
////        }
////        $data['orders'][$n]['orderItems'][$i]['variation']['collections'] = $collection_data;
////        unset($collection_data);
//
//            $image_field = $variation->field_image;
//            $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);
//            $data['orders'][$n]['orderItems'][$i]['variation']['image'] = $image->uri->url;
//
//            $gallery_field = $variation->field_gallery;
//            if (count($gallery_field) === 0) {
//              $data['orders'][$n]['orderItems'][$i]['variation']['gallery'] = null;
//            } else {
//              foreach ($gallery_field as $gallery) {
//                $item = \Drupal::entityTypeManager()->getStorage('file')->load($gallery->target_id);
//                $data['orders'][$n]['orderItems'][$i]['variation']['gallery'][] = $item->uri->url;
//              }
//            }
//
//            if ($variation->hasField('attribute_color')) {
//              $color = $variation->getAttributeValue('attribute_color');
//              $data['orders'][$n]['orderItems'][$i]['variation']['color']['name'] = $color->name->value;
//              $data['orders'][$n]['orderItems'][$i]['variation']['color']['code'] = $color->field_color->color;
//            }
//
//            if ($variation->hasField('attribute_capacity')) {
//              $capacity = $variation->getAttributeValue('attribute_capacity');
//              $data['orders'][$n]['orderItems'][$i]['variation']['capacity'] = $capacity->name->value;
//            }
//
////        $size = $variation->getAttributeValue('attribute_size');
////        $data['orders'][$n]['orderItems'][$i]['variation']['size'] = $size->name->value;
////
////        $material = $variation->getAttributeValue('attribute_material');
////        $data['orders'][$n]['orderItems'][$i]['variation']['material'] = $material->name->value;
////
////        $occasion = $variation->getAttributeValue('attribute_occasion');
////        $data['orders'][$n]['orderItems'][$i]['variation']['occasion'] = $occasion->name->value;
////
////        $style = $variation->getAttributeValue('attribute_style');
////        $data['orders'][$n]['orderItems'][$i]['variation']['style'] = $style->name->value;
//
//            $rates = \Drupal::configFactory()->getEditable('commerce_exchanger.latest_exchange_rates.default')->getRawData();
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['price'][0]['amount'] = (float)$variation->price->number;
//            $data['orders'][$n]['orderItems'][$i]['variation']['price'][0]['currency'] = $variation->price->currency_code;
//            $data['orders'][$n]['orderItems'][$i]['variation']['price'][1]['amount'] = (float)$variation->price->number * $rates['rates']['USD']['LBP']['value'];
//            $data['orders'][$n]['orderItems'][$i]['variation']['price'][1]['currency'] = key($rates['rates']['USD']);
//
//            $data['orders'][$n]['orderItems'][$i]['variation']['weight'] = $variation->weight->getValue();
//          }
//        }
//      }
//
//      // Address book
//      $profiles = $user->customer_profiles;
//      foreach ($profiles as $k => $profile) {
//        $data['addressBook'][$k]['id'] = $profile->target_id;
//        $data['addressBook'][$k]['is_default'] = (bool) Drupal::entityTypeManager()->getStorage('profile')->load($profile->target_id)->is_default->value;
//        $data['addressBook'][$k]['address'] = Drupal::entityTypeManager()->getStorage('profile')->load($profile->target_id)->address[0];
//        $data['addressBook'][$k]['phoneNumber'] = Drupal::entityTypeManager()->getStorage('profile')->load($profile->target_id)->field_phone->value;
//
//      }
//
//      $wishlistId = \Drupal::entityQuery('commerce_wishlist')
//        ->condition('uid', $user->id())
//        ->accessCheck(false)
//        ->execute();
//      $wishlistId = array_values($wishlistId);
//      $wishlist = Drupal\commerce_wishlist\Entity\Wishlist::load($wishlistId[0]);
//
//      if ($wishlist) {
//        $data['wishlist']['id'] = $wishlist->id();
//        $data['wishlist']['code'] = $wishlist->getCode();
//
//        $wishlistItems = $wishlist->getItems();
//        foreach ($wishlistItems as $n => $wishlistItem) {
//          $wishlistItemId = $wishlistItem->getPurchasableEntityId();
//          $item_entity = Drupal\commerce_product\Entity\ProductVariation::load($wishlistItemId);
//
//          $data['wishlist']['items'][$n]['variation_id'] = $item_entity->id();
//          $data['wishlist']['items'][$n]['title'] = $item_entity->getTitle();
//          $data['wishlist']['items'][$n]['sku'] = $item_entity->getSku();
//          $data['wishlist']['items'][$n]['stock']= $item_entity->field_stock_status->value;
//
//          $image_field = $item_entity->field_image;
//          $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);
//          $data['wishlist']['items'][$n]['image'] = $image->uri->url;
//        }
//      }
//    } else {
//      $data = null;
    }

    $response = [
      'status' => 200,
      'type' => 'User profile',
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
