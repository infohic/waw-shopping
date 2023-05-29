<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;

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

    $query = \Drupal::entityQuery('commerce_product_variation')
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

        $data[$k]['status'] = $product->status->getString();
        $data[$k]['id'] = $product->product_id->getString();
        $data[$k]['title'] = $product->title->getString();
        $data[$k]['body'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_body[0]['value'])));
        $data[$k]['advice'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_advice[0]['value'])));
        $data[$k]['size_fit'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_size_fit[0]['value'])));
        $data[$k]['delivery'] = trim(preg_replace('/\s+/', ' ', strip_tags($product_delivery[0]['value'])));

        $data[$k]['rating']['score'] = $product->overall_rating->score;
        $data[$k]['rating']['count'] = $product->overall_rating->count;

        foreach ($wear_with as $item) {
          $data[$k]['wearWithProducts'][] = $item->target_id;
        }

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

          $variation_description = $variation->field_description->getValue();
          $data[$k]['variations'][$key]['description'] = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));

          $categories = $variation->field_category->getValue();
          foreach ($categories as $count => $category_info) {
            $category_data[$count]['id'] = $category_info['target_id'];
            $category_data[$count]['name'] = Term::load($category_info['target_id'])->get('name')->value;
          }
          $data[$k]['variations'][$key]['categories'] = $category_data;
          unset($category_data);

          $collections = $variation->field_collection->getValue();
          foreach ($collections as $count => $collection_info) {
            $collection_data[$count]['id'] = $collection_info['target_id'];
            $collection_data[$count]['name'] = Term::load($collection_info['target_id'])->get('name')->value;
          }
          $data[$k]['variations'][$key]['collections'] = $collection_data;
          unset($collection_data);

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

          $color = $variation->getAttributeValue('attribute_color');
          $data[$k]['variations'][$key]['color']['name'] = $color->name->value;
          $data[$k]['variations'][$key]['color']['code'] = $color->field_color->color;

          $size = $variation->getAttributeValue('attribute_size');
          $data[$k]['variations'][$key]['size'] = $size->name->value;

          $material = $variation->getAttributeValue('attribute_material');
          $data[$k]['variations'][$key]['material'] = $material->name->value;

          $occasion = $variation->getAttributeValue('attribute_occasion');
          $data[$k]['variations'][$key]['occasion'] = $occasion->name->value;

          $style = $variation->getAttributeValue('attribute_style');
          $data[$k]['variations'][$key]['style'] = $style->name->value;

          $rates = \Drupal::configFactory()->getEditable('commerce_exchanger.latest_exchange_rates.default')->getRawData();

          $data[$k]['variations'][$key]['price'][0]['amount'] = (float)$variation->getPrice()->getNumber();
          $data[$k]['variations'][$key]['price'][0]['currency'] = $variation->getPrice()->getCurrencyCode();
          $data[$k]['variations'][$key]['price'][1]['amount'] = (float)$variation->getPrice()->getNumber() * $rates['rates']['USD']['AED']['value'];
          $data[$k]['variations'][$key]['price'][1]['currency'] = key($rates['rates']['USD']);

          $data[$k]['variations'][$key]['stock'] = $variation->field_stock_status->value;

          $tags = $variation->field_tags;
          foreach ($tags as $tag) {
            $data[$k]['variations'][$key]['tags'][] = Term::load($tag->target_id)->get('name')->value;
          }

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
