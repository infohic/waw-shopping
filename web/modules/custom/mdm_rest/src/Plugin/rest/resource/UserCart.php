<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal;
use Drupal\commerce_order\AddressBook;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_product\Entity\Product;
use Drupal\mdm_rest\Helpers\DataBuilder\CartDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;
use Drupal\user\Entity\User;

/**
 * Provides a resource for profile current cart
 *
 * @RestResource(
 *   id = "user_cart_resource",
 *   label = @Translation("User cart"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/cart"
 *   }
 * )
 */
class UserCart extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $data = [];

//    $user = User::load(Drupal::currentUser()->id());
//    $entity_manager = \Drupal::entityTypeManager();
//    $store = $entity_manager->getStorage('commerce_store')->loadDefault();
//    $cart_provider = \Drupal::service('commerce_cart.cart_provider');
//    $orders[] = $cart_provider->getCart('default', $store, $user);
//
//    foreach ($orders as $order) {
//      if ($order->cart->value) {
//        $shipping = $order->shipments->first()->entity;
//
//        $order_items = Order::load($order->order_id->value)->getItems();
//
//        foreach ($order->coupons as $i => $coupon) {
//          $couponsIds[$i] = $coupon->target_id;
//          $coupons = Drupal\commerce_promotion\Entity\Coupon::loadMultiple($couponsIds);
//          $coupons = array_values($coupons);
//          foreach ($coupons as $couponData) {
//            $promotion = Drupal\commerce_promotion\Entity\Promotion::load($couponData->getPromotionId());
//            $couponsData[$i]['id'] = $couponData->id();
//            $couponsData[$i]['status'] = (bool) $couponData->status->value;
//            $couponsData[$i]['promotionName'] = $promotion->getName();
//            $couponsData[$i]['promotionDescription'] = $promotion->getDescription();
//            $couponsData[$i]['code'] = $couponData->getCode();
//            $couponsData[$i]['startDate'] = $couponData->start_date->value;
//            $couponsData[$i]['endDate'] = $couponData->end_date->value;
//            $couponsData[$i]['usageLimit'] = $couponData->usage_limit->value;
//            $couponsData[$i]['usageLimitCustomer'] = $couponData->usage_limit_customer->value;
//          }
//        }
//
//        foreach ($order_items as $order_item) {
//          $item_ids[] = $order_item->order_item_id->getString();
//        }
//
//        $data[0]['orderId'] = $order->order_id->value;
//        $data[0]['orderNumber'] = $order->order_number->value;
//        $data[0]['email'] = Order::load($order->order_id->value)->getEmail();
//        $data[0]['orderPlaced'] = $order->placed->value ? Drupal::service('date.formatter')->format($order->placed->value, 'short') : null;
//        $data[0]['orderCompleted'] = $order->completed->value ? Drupal::service('date.formatter')->format($order->completed->value, 'short') : null;
//        $data[0]['orderStatus'] = $order->state->value;
//        $data[0]['orderShippingPrice']['number'] = $shipping->amount->number;
//        $data[0]['orderShippingPrice']['currency_code'] = $shipping->amount->currency_code;
////        $data[0]['orderSubtotalPrice']['number'] = Order::load($order->order_id->value)->getSubtotalPrice()->getNumber();
////        $data[0]['orderSubtotalPrice']['currency_code'] = $order->Order::load($order->order_id->value)->getSubtotalPrice()->getCurrencyCode();
//        $data[0]['orderTotalPrice']['number'] = Order::load($order->order_id->value)->getTotalPrice() !== null ? Order::load($order->order_id->value)->getTotalPrice()->getNumber() : null;
//        $data[0]['orderTotalPrice']['currency_code'] = Order::load($order->order_id->value)->getTotalPrice() !== null ? Order::load($order->order_id->value)->getTotalPrice()->getCurrencyCode() : null;
//        $data[0]['orderTotalPaid']['number'] = Order::load($order->order_id->value)->getTotalPaid() !== null ? Order::load($order->order_id->value)->getTotalPaid()->getNumber() : null;
//        $data[0]['orderTotalPaid']['currency_code'] = Order::load($order->order_id->value)->getTotalPaid() !== null ? Order::load($order->order_id->value)->getTotalPaid()->getCurrencyCode() : null;
////        $data[0]['orderBillingInfo'] = Order::load($order->order_id->value)->getBillingProfile()->address;
////        $data[0]['orderShippingInfo'] = $shipping->shipping_profile->first()->entity->address;
////        $data[0]['orderShippingMethod'] = $shipping->shipping_method->first()->entity->plugin->target_plugin_configuration["rate_label"];
//        $data[0]['coupons'] = $couponData;
//
//        if (!empty($item_ids)) {
//          $purchased_products = Drupal\commerce_order\Entity\OrderItem::loadMultiple($item_ids);
//          $purchased_products = array_values($purchased_products);
//
//          foreach ($purchased_products as $i => $purchased_product) {
//            $quantity = (int) $purchased_product->getQuantity();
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
//            $data[0]['orderItems'][$i]['order_item_id'] = $purchased_product->order_item_id->getString();
//            $data[0]['orderItems'][$i]['quantity'] = $quantity;
//            $data[0]['orderItems'][$i]['status'] = $product->status->getString();
//            $data[0]['orderItems'][$i]['id'] = $product->product_id->getString();
//            $data[0]['orderItems'][$i]['title'] = $product->title->getString();
//            $data[0]['orderItems'][$i]['rating']['score'] = $product->overall_rating->score;
//            $data[0]['orderItems'][$i]['rating']['count'] = $product->overall_rating->count;
//            $data[0]['orderItems'][$i]['parent_code'] = $product->field_parent_code->getString();
//
//            $data[0]['orderItems'][$i]['relatedProducts'] = $related_products_query->execute();
//            // Excluding current product id from related products
//            unset($data[0]['orderItems'][$i]['relatedProducts'][$product_id]);
//
//            $data[0]['orderItems'][$i]['relatedProducts'] = array_values($data[0]['orderItems'][$i]['relatedProducts']);
//
//            // Loading product variation
//            $variation = Drupal\commerce_product\Entity\ProductVariation::load($variatiaon_id);
//
//            $data[0]['orderItems'][$i]['variation']['variation_id'] = $variation->id();
//            $data[0]['orderItems'][$i]['variation']['variation_id'] = $variation->id();
//            $data[0]['orderItems'][$i]['variation']['title'] = $variation->getTitle();
//            $data[0]['orderItems'][$i]['variation']['sku'] = $variation->getSku();
//
//            $categories = $variation->field_category->getValue();
//            foreach ($categories as $count => $category_info) {
//              $category_data[$count]['id'] = $category_info['target_id'];
//              $category_data[$count]['name'] = \Drupal\taxonomy\Entity\Term::load($category_info['target_id'])->get('name')->value;
//            }
//            $data[0]['orderItems'][$i]['variation']['categories'] = $category_data;
//            unset($category_data);
//
//            $data[0]['orderItems'][$i]['variation']['brand_name'] = $variation->manufacturer->getString();
//
//            $data[0]['orderItems'][$i]['variation']['depth'] = $variation->depth->getString();
//
//            $data[0]['orderItems'][$i]['variation']['ean13'] = $variation->ean13->getString();
//
//            $data[0]['orderItems'][$i]['variation']['height'] = $variation->height->getString();
//
//            $data[0]['orderItems'][$i]['variation']['isbn'] = $variation->isbn->getString();
//
//            $data[0]['orderItems'][$i]['variation']['product_type'] = $variation->producttype->getString();
//
//            $data[0]['orderItems'][$i]['variation']['quantity'] = $variation->quantity->getString();
//
//            $data[0]['orderItems'][$i]['variation']['size'] = $variation->size->getString();
//
//            $data[0]['orderItems'][$i]['variation']['supplier_name'] = $variation->suppliername->getString();
//
//            $data[0]['orderItems'][$i]['variation']['type_of_product'] = $variation->typofpro->getString();
//
//            $data[0]['orderItems'][$i]['variation']['volume'] = $variation->volume->getString();
//
//            $data[0]['orderItems'][$i]['variation']['width'] = $variation->width->getString();
//
//            $variation_short_description = $variation->shodes->getValue();
//            $data[0]['orderItems'][$i]['variation']['short_description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_short_description[0]['value'])));
//
//            $variation_description = $variation->description->getValue();
//            $data[0]['orderItems'][$i]['variation']['description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));
//
//            $variation_ingredients = $variation->productingredients->getValue();
//            $data[0]['orderItems'][$i]['variation']['product_ingredients'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_ingredients[0]['value'])));
//
//            if ($variation->hasField('use')) {
//              $variation_use = $variation->use->getValue();
//              $data[0]['orderItems'][$i]['variation']['product_use'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_use[0]['value'])));
//            }
//            if ($variation->hasField('concern')) {
//              $variation_concern = $variation->concern->getValue();
//              $data[0]['orderItems'][$i]['variation']['concern'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_concern[0]['value'])));
//            }
//            if ($variation->hasField('texture')) {
//              $variation_texture = $variation->texture->getValue();
//              $data[0]['orderItems'][$i]['variation']['texture'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_texture[0]['value'])));
//            }
//
//            $variation_country_of_dis = $variation->couofdis->getValue();
//            $data[0]['orderItems'][$i]['variation']['country_of_distribution'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_dis[0]['value'])));
//
//            $variation_country_of_or = $variation->couofori->getValue();
//            $data[0]['orderItems'][$i]['variation']['country_of_origin'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_or[0]['value'])));
//
////        $collections = $variation->field_collection->getValue();
////        foreach ($collections as $count => $collection_info) {
////          $collection_data[$count]['id'] = $collection_info['target_id'];
////          $collection_data[$count]['name'] = Term::load($collection_info['target_id'])->get('name')->value;
////        }
////        $data[0]['orderItems'][$i]['variation']['collections'] = $collection_data;
////        unset($collection_data);
//
//            $image_field = $variation->field_image;
//            $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);
//            $data[0]['orderItems'][$i]['variation']['image'] = $image->uri->url;
//
//            $gallery_field = $variation->field_gallery;
//            if (count($gallery_field) === 0) {
//              $data[0]['orderItems'][$i]['variation']['gallery'] = null;
//            } else {
//              foreach ($gallery_field as $gallery) {
//                $item = \Drupal::entityTypeManager()->getStorage('file')->load($gallery->target_id);
//                $data[0]['orderItems'][$i]['variation']['gallery'][] = $item->uri->url;
//              }
//            }
//
//            if ($variation->hasField('attribute_color')) {
//              $color = $variation->getAttributeValue('attribute_color');
//              $data[0]['orderItems'][$i]['variation']['color']['name'] = $color->name->value;
//              $data[0]['orderItems'][$i]['variation']['color']['code'] = $color->field_color->color;
//            }
//
//            if ($variation->hasField('attribute_capacity')) {
//              $capacity = $variation->getAttributeValue('attribute_capacity');
//              $data[0]['orderItems'][$i]['variation']['capacity'] = $capacity->name->value;
//            }
//
////        $size = $variation->getAttributeValue('attribute_size');
////        $data[0]['orderItems'][$i]['variation']['size'] = $size->name->value;
////
////        $material = $variation->getAttributeValue('attribute_material');
////        $data[0]['orderItems'][$i]['variation']['material'] = $material->name->value;
////
////        $occasion = $variation->getAttributeValue('attribute_occasion');
////        $data[0]['orderItems'][$i]['variation']['occasion'] = $occasion->name->value;
////
////        $style = $variation->getAttributeValue('attribute_style');
////        $data[0]['orderItems'][$i]['variation']['style'] = $style->name->value;
//
//            $rates = \Drupal::configFactory()->getEditable('commerce_exchanger.latest_exchange_rates.default')->getRawData();
//
//            $data[0]['orderItems'][$i]['variation']['price'][0]['amount'] = (float)$variation->price->number;
//            $data[0]['orderItems'][$i]['variation']['price'][0]['currency'] = $variation->price->currency_code;
//            $data[0]['orderItems'][$i]['variation']['price'][1]['amount'] = (float)$variation->price->number * $rates['rates']['USD']['LBP']['value'];
//            $data[0]['orderItems'][$i]['variation']['price'][1]['currency'] = key($rates['rates']['USD']);
//
//            $data[0]['orderItems'][$i]['variation']['weight'] = $variation->weight->getValue();
//          }
//        }
//      }
//    }

      $response = [
        'status' => 200,
        'type' => 'User cart',
        'message' => t('Success'),
        'data' => CartDataBuilder::create()->getData(),
      ];

      $build = [
        '#cache' => [
          'max-age' => 0,
        ],
      ];
      return (new ResourceResponse($response, 200))->addCacheableDependency($build);
    }
  }
