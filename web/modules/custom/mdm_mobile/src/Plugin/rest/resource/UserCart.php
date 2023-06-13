<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal;
use Drupal\commerce_order\AddressBook;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_product\Entity\Product;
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

    $user = User::load(Drupal::currentUser()->id());

    $orders = Drupal::entityTypeManager()
      ->getStorage('commerce_order')
      ->loadByProperties(['uid' => $user->id()]);

    $orders = array_values($orders);

    foreach ($orders as $order) {
      if ($order->cart->value) {
        $shipping = $order->shipments->first()->entity;

        $order_items = Order::load($order->order_id->value)->getItems();

        foreach ($order_items as $order_item) {
          $item_ids[] = $order_item->order_item_id->getString();
        }

        $data[0]['orderId'] = $order->order_id->value;
        $data[0]['orderNumber'] = $order->order_number->value;
        $data[0]['email'] = Order::load($order->order_id->value)->getEmail();
        $data[0]['orderPlaced'] = $order->placed->value ? Drupal::service('date.formatter')->format($order->placed->value, 'short') : null;
        $data[0]['orderCompleted'] = $order->completed->value ? Drupal::service('date.formatter')->format($order->completed->value, 'short') : null;
        $data[0]['orderStatus'] = $order->state->value;
        $data[0]['orderShippingPrice'] = $shipping->amount;
//        $data[0]['orderSubtotalPrice'][0]['number'] = Order::load($order->order_id->value)->getSubtotalPrice()->getNumber();
//        $data[0]['orderSubtotalPrice'][0]['currency_code'] = Order::load($order->order_id->value)->getSubtotalPrice()->getCurrencyCode();
        $data[0]['orderTotalPrice'] = $order->total_price;
        $data[0]['orderTotalPaid'] = $order->total_paid;
//        $data[0]['orderBillingInfo'] = Order::load($order->order_id->value)->getBillingProfile()->address;
//        $data[0]['orderShippingInfo'] = $shipping->shipping_profile->first()->entity->address;
//        $data[0]['orderShippingMethod'] = $shipping->shipping_method->first()->entity->plugin->target_plugin_configuration["rate_label"];

        if (!empty($item_ids)) {
          $purchased_products = Drupal\commerce_order\Entity\OrderItem::loadMultiple($item_ids);
          $purchased_products = array_values($purchased_products);
          
          foreach ($purchased_products as $i => $purchased_product) {
            $quantity = $purchased_product->getQuantity();
            $variatiaon_id = $purchased_product->getPurchasedEntityId();
            $product_id = $purchased_product->getPurchasedEntity()->product_id->target_id;
            $product = Product::load($product_id);
            $product_body = $product->body->getValue();
            $product_advice = $product->field_advice->getValue();
            $product_size_fit = $product->field_size_fit->getValue();
            $product_delivery = $product->field_delivery->getValue();
            $wear_with = $product->field_wear_it_with_product;
            $category_id = $product->field_categories->getString();
            $related_products_query = \Drupal::entityQuery('commerce_product')
              ->condition('field_categories', $category_id)
              ->condition('status', 1)
              ->range(0, 10)
              ->sort('created', 'DESC')
              ->accessCheck(false);

            $data[0]['orderItems'][$i]['order_item_id'] = $purchased_product->order_item_id->getString();
            $data[0]['orderItems'][$i]['quantity'] = $quantity;
            $data[0]['orderItems'][$i]['status'] = $product->status->getString();
            $data[0]['orderItems'][$i]['id'] = $product->product_id->getString();
            $data[0]['orderItems'][$i]['title'] = $product->title->getString();
            $data[0]['orderItems'][$i]['body'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_body[0]['value'])));
            $data[0]['orderItems'][$i]['advice'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_advice[0]['value'])));
            $data[0]['orderItems'][$i]['size_fit'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_size_fit[0]['value'])));
            $data[0]['orderItems'][$i]['delivery'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_delivery[0]['value'])));
            $data[0]['orderItems'][$i]['rating']['score'] = $product->overall_rating->score;
            $data[0]['orderItems'][$i]['rating']['count'] = $product->overall_rating->count;

            foreach ($wear_with as $item) {
              $data[0]['orderItems'][$i]['wearWithProducts'][] = $item->target_id;
            }

            $data[0]['orderItems'][$i]['relatedProducts'] = $related_products_query->execute();
            // Excluding current product id from related products
            unset($data[0]['orderItems'][$i]['relatedProducts'][$product_id]);

            $data[0]['orderItems'][$i]['relatedProducts'] = array_values($data[0]['orderItems'][$i]['relatedProducts']);

            // Loading product variation
            $variation = Drupal\commerce_product\Entity\ProductVariation::load($variatiaon_id);

            $data[0]['orderItems'][$i]['variation']['variation_id'] = $variation->id();
            $data[0]['orderItems'][$i]['variation']['title'] = $variation->getTitle();
            $data[0]['orderItems'][$i]['variation']['sku'] = $variation->getSku();

            $variation_description = $variation->field_description->getValue();
            $data[0]['orderItems'][$i]['variation']['description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));

            $categories = $variation->field_category->getValue();
            foreach ($categories as $count => $category_info) {
              $category_data[$count]['id'] = $category_info['target_id'];
              $category_data[$count]['name'] = Term::load($category_info['target_id'])->get('name')->value;
            }
            $data[0]['orderItems'][$i]['variation']['categories'] = $category_data;

            $collections = $variation->field_collection->getValue();
            foreach ($collections as $count => $collection_info) {
              $collection_data[$count]['id'] = $collection_info['target_id'];
              $collection_data[$count]['name'] = Term::load($collection_info['target_id'])->get('name')->value;
            }
            $data[0]['orderItems'][$i]['variation']['collections'] = $collection_data;

            $image_field = $variation->field_image;
            $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);
            $data[0]['orderItems'][$i]['variation']['image'] = $image->uri->url;

            $gallery_field = $variation->field_gallery;
            if (count($gallery_field) === 0) {
              $data[0]['orderItems'][$i]['variation']['gallery'] = null;
            } else {
              foreach ($gallery_field as $gallery) {
                $item = \Drupal::entityTypeManager()->getStorage('file')->load($gallery->target_id);
                $data[0]['orderItems'][$i]['variation']['gallery'][] = $item->uri->url;
              }
            }

            $color = $variation->getAttributeValue('attribute_color');
            $data[0]['orderItems'][$i]['variation']['color']['name'] = $color->name->value;
            $data[0]['orderItems'][$i]['variation']['color']['code'] = $color->field_color->color;

            $size = $variation->getAttributeValue('attribute_size');
            $data[0]['orderItems'][$i]['variation']['size'] = $size->name->value;

            $material = $variation->getAttributeValue('attribute_material');
            $data[0]['orderItems'][$i]['variation']['material'] = $material->name->value;

            $occasion = $variation->getAttributeValue('attribute_occasion');
            $data[0]['orderItems'][$i]['variation']['occasion'] = $occasion->name->value;

            $style = $variation->getAttributeValue('attribute_style');
            $data[0]['orderItems'][$i]['variation']['style'] = $style->name->value;

            $rates = \Drupal::configFactory()->getEditable('commerce_exchanger.latest_exchange_rates.default')->getRawData();

            $data[0]['orderItems'][$i]['variation']['price'][0]['amount'] = (float)$variation->getPrice()->getNumber();
            $data[0]['orderItems'][$i]['variation']['price'][0]['currency'] = $variation->getPrice()->getCurrencyCode();
            $data[0]['orderItems'][$i]['variation']['price'][1]['amount'] = (float)$variation->getPrice()->getNumber() * $rates['rates']['USD']['AED']['value'];
            $data[0]['orderItems'][$i]['variation']['price'][1]['currency'] = key($rates['rates']['USD']);

            $data[0]['orderItems'][$i]['variation']['stock'] = $variation->field_stock_status->value;

            $tags = $variation->field_tags;
            foreach ($tags as $tag) {
              $data[0]['orderItems'][$i]['variation']['tags'][] = Term::load($tag->target_id)->get('name')->value;
            }

            $data[0]['orderItems'][$i]['variation']['weight'] = $variation->weight->getValue();
          }
        }
      }
    }

      $response = [
        'status' => 200,
        'type' => 'User cart',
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
