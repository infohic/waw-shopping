<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce_product\Entity\Product;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;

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

    $data[0]['status'] = $product->status->getString();
    $data[0]['id'] = $product->product_id->getString();
    $data[0]['title'] = $product->title->getString();
    $data[0]['body'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_body[0]['value'])));
    $data[0]['advice'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_advice[0]['value'])));
    $data[0]['size_fit'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_size_fit[0]['value'])));
    $data[0]['delivery'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_delivery[0]['value'])));
    $data[0]['rating']['score'] = $product->overall_rating->score;
    $data[0]['rating']['count'] = $product->overall_rating->count;

    foreach ($wear_with as $item) {
      $data[0]['wearWithProducts'][] = $item->target_id;
    }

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

      $variation_description = $variation->field_description->getValue();
      $data[0]['variations'][$key]['description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));

      $categories = $variation->field_category->getValue();
      foreach ($categories as $count => $category_info) {
        $category_data[$count]['id'] = $category_info['target_id'];
        $category_data[$count]['name'] = Term::load($category_info['target_id'])->get('name')->value;
      }
      $data[0]['variations'][$key]['categories'] = $category_data;

      $collections = $variation->field_collection->getValue();
      foreach ($collections as $count => $collection_info) {
        $collection_data[$count]['id'] = $collection_info['target_id'];
        $collection_data[$count]['name'] = Term::load($collection_info['target_id'])->get('name')->value;
      }
      $data[0]['variations'][$key]['collections'] = $collection_data;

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

      $color = $variation->getAttributeValue('attribute_color');
      $data[0]['variations'][$key]['color']['name'] = $color->name->value;
      $data[0]['variations'][$key]['color']['code'] = $color->field_color->color;

      $size = $variation->getAttributeValue('attribute_size');
      $data[0]['variations'][$key]['size'] = $size->name->value;

      $material = $variation->getAttributeValue('attribute_material');
      $data[0]['variations'][$key]['material'] = $material->name->value;

      $occasion = $variation->getAttributeValue('attribute_occasion');
      $data[0]['variations'][$key]['occasion'] = $occasion->name->value;

      $style = $variation->getAttributeValue('attribute_style');
      $data[0]['variations'][$key]['style'] = $style->name->value;

      $rates = \Drupal::configFactory()->getEditable('commerce_exchanger.latest_exchange_rates.default')->getRawData();

      $data[0]['variations'][$key]['price'][0]['amount'] = (float)$variation->getPrice()->getNumber();
      $data[0]['variations'][$key]['price'][0]['currency'] = $variation->getPrice()->getCurrencyCode();
      $data[0]['variations'][$key]['price'][1]['amount'] = (float)$variation->getPrice()->getNumber() * $rates['rates']['USD']['AED']['value'];
      $data[0]['variations'][$key]['price'][1]['currency'] = key($rates['rates']['USD']);

      $data[0]['variations'][$key]['stock']= $variation->field_stock_status->value;

      $tags = $variation->field_tags;
      foreach ($tags as $tag) {
        $data[0]['variations'][$key]['tags'][] = Term::load($tag->target_id)->get('name')->value;
      }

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
