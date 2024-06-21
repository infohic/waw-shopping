<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Product;

use Drupal\commerce_product\Entity\Product;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a resource to get product info by id.
 *
 * @RestResource(
 *   id = "products_resource",
 *   label = @Translation("List product info resource"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/productInfo/{product_id}"
 *   }
 * )
 */
class ListProductInfoResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get($product_id = null) {
    $data = [];
    $product = Product::load($product_id);
    $category_id = $product->field_categories->getString();

    $entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product');

    $related_products_query = $entity_storage->getQuery()
      ->condition('field_categories', $category_id)
      ->condition('status', 1)
      ->range(0, 10)
      ->sort('created', 'DESC')
      ->accessCheck(false);

    $data[0]['status'] = $product->status->getString();
    $data[0]['id'] = $product->product_id->getString();
    $data[0]['title'] = $product->title->getString();
    $data[0]['parent_code'] = $product->field_parent_code->getString();

    $data[0]['rating']['score'] = $product->overall_rating->score;
    $data[0]['rating']['count'] = $product->overall_rating->count;

    $data[0]['relatedProducts'] = $related_products_query->execute();
    // Excluding current product id from related products
    unset($data[0]['relatedProducts'][$product_id]);

    $data[0]['relatedProducts'] = array_values($data[0]['relatedProducts']);

    // Loading product variations
    $variations = $product->getVariations();
    foreach ($variations as $key => $variation) {
      $data[0]['variations'][$key]['variation_id'] = $variation->id();
      $data[0]['variations'][$key]['title'] = $variation->getTitle();
      $data[0]['variations'][$key]['sku'] = $variation->getSku();

      $categories = $variation->field_category->getValue();
      foreach ($categories as $count => $category_info) {
        $category_data[$count]['id'] = $category_info['target_id'];
        $category_data[$count]['name'] = \Drupal\taxonomy\Entity\Term::load($category_info['target_id'])->get('name')->value;
      }
      $data[0]['variations'][$key]['categories'] = $category_data;
      unset($category_data);

//      $data[0]['variations'][$key]['brand_name'] = $variation->manufacturer->getString();

      $data[0]['variations'][$key]['depth'] = $variation->depth->getString();

      $data[0]['variations'][$key]['ean13'] = $variation->ean13->getString();

      $data[0]['variations'][$key]['height'] = $variation->height->getString();

      $data[0]['variations'][$key]['isbn'] = $variation->isbn->getString();

      $data[0]['variations'][$key]['product_type'] = $variation->producttype->getString();

      $data[0]['variations'][$key]['quantity'] = $variation->quantity->getString();

      $data[0]['variations'][$key]['size'] = $variation->size->getString();

      $data[0]['variations'][$key]['supplier_name'] = $variation->suppliername->getString();

      $data[0]['variations'][$key]['type_of_product'] = $variation->typofpro->getString();

      $data[0]['variations'][$key]['volume'] = $variation->volume->getString();

      $data[0]['variations'][$key]['width'] = $variation->width->getString();

      $variation_short_description = $variation->shodes->getValue();
      $data[0]['variations'][$key]['short_description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_short_description[0]['value'])));

      $variation_description = $variation->description->getValue();
      $data[0]['variations'][$key]['description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));

      $variation_ingredients = $variation->productingredients->getValue();
      $data[0]['variations'][$key]['product_ingredients'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_ingredients[0]['value'])));

      if ($variation->hasField('use')) {
        $variation_use = $variation->use->getValue();
        $data[0]['variations'][$key]['product_use'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_use[0]['value'])));
      }
      if ($variation->hasField('concern')) {
        $variation_concern = $variation->concern->getValue();
        $data[0]['variations'][$key]['concern'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_concern[0]['value'])));
      }
      if ($variation->hasField('texture')) {
        $variation_texture = $variation->texture->getValue();
        $data[0]['variations'][$key]['texture'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_texture[0]['value'])));
      }

      $variation_country_of_dis = $variation->couofdis->getValue();
      $data[0]['variations'][$key]['country_of_distribution'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_dis[0]['value'])));

      $variation_country_of_or = $variation->couofori->getValue();
      $data[0]['variations'][$key]['country_of_origin'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_or[0]['value'])));

//        $collections = $variation->field_collection->getValue();
//        foreach ($collections as $count => $collection_info) {
//          $collection_data[$count]['id'] = $collection_info['target_id'];
//          $collection_data[$count]['name'] = Term::load($collection_info['target_id'])->get('name')->value;
//        }
//        $data[0]['variations'][$key]['collections'] = $collection_data;
//        unset($collection_data);

      $image_field = $variation->field_image;
      $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);
      $data[0]['variations'][$key]['image'] = $image->uri->url;

      $gallery_field = $variation->field_gallery;
      if (count($gallery_field) === 0) {
        $data[0]['variations'][$key]['gallery'] = null;
      } else {
        foreach ($gallery_field as $gallery) {
          $item = \Drupal::entityTypeManager()->getStorage('file')->load($gallery->target_id);
          $data[0]['variations'][$key]['gallery'][] = $item->uri->url;
        }
      }

      if ($variation->hasField('attribute_color')) {
        $color = $variation->getAttributeValue('attribute_color');
        $data[0]['variations'][$key]['color']['name'] = $color->name->value;
        $data[0]['variations'][$key]['color']['code'] = $color->field_color->color;
      }

      if ($variation->hasField('attribute_capacity')) {
        $capacity = $variation->getAttributeValue('attribute_capacity');
        $data[0]['variations'][$key]['capacity'] = $capacity->name->value;
      }

      if ($variation->hasField('attribute_scent')) {
        $scent = $variation->getAttributeValue('attribute_scent');
        $scent_image = \Drupal::entityTypeManager()->getStorage('file')->load($scent->field_image->target_id);
        $data[0]['variations'][$key]['scent']['name'] = $scent->name->value;
        $data[0]['variations'][$key]['scent']['image'] = $scent_image->uri->url;
      }

//        $size = $variation->getAttributeValue('attribute_size');
//        $data[0]['variations'][$key]['size'] = $size->name->value;
//
//        $material = $variation->getAttributeValue('attribute_material');
//        $data[0]['variations'][$key]['material'] = $material->name->value;
//
//        $occasion = $variation->getAttributeValue('attribute_occasion');
//        $data[0]['variations'][$key]['occasion'] = $occasion->name->value;
//
//        $style = $variation->getAttributeValue('attribute_style');
//        $data[0]['variations'][$key]['style'] = $style->name->value;

      $rates = \Drupal::configFactory()->getEditable('commerce_exchanger.latest_exchange_rates.default')->getRawData();

      $data[0]['variations'][$key]['price'][0]['amount'] = (float)$variation->price->number;
      $data[0]['variations'][$key]['price'][0]['currency'] = $variation->price->currency_code;
      $data[0]['variations'][$key]['price'][1]['amount'] = (float)$variation->price->number * $rates['rates']['USD']['LBP']['value'];
      $data[0]['variations'][$key]['price'][1]['currency'] = key($rates['rates']['USD']);

      $data[0]['variations'][$key]['weight'] = $variation->weight->getValue();
    }

    $response = [
      'status' => 200,
      'type' => 'Product Info',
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
