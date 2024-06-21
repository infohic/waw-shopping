<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Product;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a resource to get products info by category
 *
 * @RestResource(
 *   id = "product_category_info_resource",
 *   label = @Translation("List all products by category"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/category-products/{category_id}"
 *   }
 * )
 */
class ListProductsCategoriesResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get($category_id = null) {
    $data = [];

    $category = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($category_id);

    $product_entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product');

    $query = $product_entity_storage->getQuery()
      ->condition('field_category', $category_id)
      ->condition('status', 1)
      ->accessCheck(false);

    $vids = $query->execute();
    $variations = ProductVariation::loadMultiple($vids);
    foreach ($variations as $variation) {
      $product_ids[] = $variation->get('product_id')->getString();
      $product_ids = array_unique($product_ids);
    }

    if (!empty($product_ids)) {
      $products = Product::loadMultiple($product_ids);
      $products = array_values($products);
      foreach ($products as $k => $product) {
        $category_id = $product->field_categories->getString();

        $variation_entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');

        $related_products_query = $variation_entity_storage->getQuery()
          ->condition('field_categories', $category_id)
          ->condition('status', 1)
          ->range(0, 10)
          ->sort('created', 'DESC')
          ->accessCheck(false);

        $data[$k]['status'] = $product->status->getString();
        $data[$k]['id'] = $product->product_id->getString();
        $data[$k]['title'] = $product->title->getString();
        $data[$k]['parent_code'] = $product->field_parent_code->getString();

        $data[$k]['rating']['score'] = $product->overall_rating->score;
        $data[$k]['rating']['count'] = $product->overall_rating->count;

        $data[$k]['relatedProducts'] = $related_products_query->execute();
        // Excluding current product id from related products
        unset($data[$k]['relatedProducts'][$product->product_id->getString()]);

        $data[$k]['relatedProducts'] = array_values($data[$k]['relatedProducts']);

        // Loading product variations
        $variations = $product->getVariations();
        foreach ($variations as $key => $variation) {
          $data[$k]['variations'][$key]['variation_id'] = $variation->id();
          $data[$k]['variations'][$key]['title'] = $variation->getTitle();
          $data[$k]['variations'][$key]['sku'] = $variation->getSku();

          $categories = $variation->field_category->getValue();
          foreach ($categories as $count => $category_info) {
            $category_data[$count]['id'] = $category_info['target_id'];
            $category_data[$count]['name'] = \Drupal\taxonomy\Entity\Term::load($category_info['target_id'])->get('name')->value;
          }
          $data[$k]['variations'][$key]['categories'] = $category_data;
          unset($category_data);

//          $data[$k]['variations'][$key]['brand_name'] = $variation->manufacturer->getString();

          $data[$k]['variations'][$key]['depth'] = $variation->depth->getString();

          $data[$k]['variations'][$key]['ean13'] = $variation->ean13->getString();

          $data[$k]['variations'][$key]['height'] = $variation->height->getString();

          $data[$k]['variations'][$key]['isbn'] = $variation->isbn->getString();

          $data[$k]['variations'][$key]['product_type'] = $variation->producttype->getString();

          $data[$k]['variations'][$key]['quantity'] = $variation->quantity->getString();

          $data[$k]['variations'][$key]['size'] = $variation->size->getString();

          $data[$k]['variations'][$key]['supplier_name'] = $variation->suppliername->getString();

          $data[$k]['variations'][$key]['type_of_product'] = $variation->typofpro->getString();

          $data[$k]['variations'][$key]['volume'] = $variation->volume->getString();

          $data[$k]['variations'][$key]['width'] = $variation->width->getString();

          $variation_short_description = $variation->shodes->getValue();
          $data[$k]['variations'][$key]['short_description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_short_description[0]['value'])));

          $variation_description = $variation->description->getValue();
          $data[$k]['variations'][$key]['description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));

          $variation_ingredients = $variation->productingredients->getValue();
          $data[$k]['variations'][$key]['product_ingredients'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_ingredients[0]['value'])));

          if ($variation->hasField('use')) {
            $variation_use = $variation->use->getValue();
            $data[$k]['variations'][$key]['product_use'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_use[0]['value'])));
          }
          if ($variation->hasField('concern')) {
            $variation_concern = $variation->concern->getValue();
            $data[$k]['variations'][$key]['concern'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_concern[0]['value'])));
          }
          if ($variation->hasField('texture')) {
            $variation_texture = $variation->texture->getValue();
            $data[$k]['variations'][$key]['texture'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_texture[0]['value'])));
          }

          $variation_country_of_dis = $variation->couofdis->getValue();
          $data[$k]['variations'][$key]['country_of_distribution'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_dis[0]['value'])));

          $variation_country_of_or = $variation->couofori->getValue();
          $data[$k]['variations'][$key]['country_of_origin'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_or[0]['value'])));

//        $collections = $variation->field_collection->getValue();
//        foreach ($collections as $count => $collection_info) {
//          $collection_data[$count]['id'] = $collection_info['target_id'];
//          $collection_data[$count]['name'] = Term::load($collection_info['target_id'])->get('name')->value;
//        }
//        $data[$k]['variations'][$key]['collections'] = $collection_data;
//        unset($collection_data);

          $image_field = $variation->field_image;
          $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);
          $data[$k]['variations'][$key]['image'] = $image->uri->url;

          $gallery_field = $variation->field_gallery;
          if (count($gallery_field) === 0) {
            $data[$k]['variations'][$key]['gallery'] = null;
          } else {
            foreach ($gallery_field as $gallery) {
              $item = \Drupal::entityTypeManager()->getStorage('file')->load($gallery->target_id);
              $data[$k]['variations'][$key]['gallery'][] = $item->uri->url;
            }
          }

          if ($variation->hasField('attribute_color')) {
            $color = $variation->getAttributeValue('attribute_color');
            $data[$k]['variations'][$key]['color']['name'] = $color->name->value;
            $data[$k]['variations'][$key]['color']['code'] = $color->field_color->color;
          }

          if ($variation->hasField('attribute_capacity')) {
            $capacity = $variation->getAttributeValue('attribute_capacity');
            $data[$k]['variations'][$key]['capacity'] = $capacity->name->value;
          }

//        $size = $variation->getAttributeValue('attribute_size');
//        $data[$k]['variations'][$key]['size'] = $size->name->value;
//
//        $material = $variation->getAttributeValue('attribute_material');
//        $data[$k]['variations'][$key]['material'] = $material->name->value;
//
//        $occasion = $variation->getAttributeValue('attribute_occasion');
//        $data[$k]['variations'][$key]['occasion'] = $occasion->name->value;
//
//        $style = $variation->getAttributeValue('attribute_style');
//        $data[$k]['variations'][$key]['style'] = $style->name->value;

          $rates = \Drupal::configFactory()->getEditable('commerce_exchanger.latest_exchange_rates.default')->getRawData();

          $data[$k]['variations'][$key]['price'][0]['amount'] = (float)$variation->price->number;
          $data[$k]['variations'][$key]['price'][0]['currency'] = $variation->price->currency_code;
          $data[$k]['variations'][$key]['price'][1]['amount'] = (float)$variation->price->number * $rates['rates']['USD']['LBP']['value'];
          $data[$k]['variations'][$key]['price'][1]['currency'] = key($rates['rates']['USD']);

          $data[$k]['variations'][$key]['weight'] = $variation->weight->getValue();
        }
      }
    }

    $response = [
      'status' => 200,
      'type' => $category->name->value . ' Category Products Info',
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
