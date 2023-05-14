<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\commerce_product\Entity\Product;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides a resource to get all products info
 *
 * @RestResource(
 *   id = "product_info_resource",
 *   label = @Translation("List all products resource"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/products"
 *   }
 * )
 */
class ListProductsResource extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $data = [];
    $products = Product::loadMultiple();
    $products = array_values($products);
    foreach ($products as $k => $product) {
      $product_body = $product->body->getValue();
      $product_advice = $product->field_advice->getValue();
      $product_size_fit = $product->field_size_fit->getValue();
      $product_delivery = $product->field_delivery->getValue();

      $data[$k]['id'] = $product->product_id->getString();
      $data[$k]['title'] = $product->title->getString();
      $data[$k]['body'] = $product_body[0]['value'];
      $data[$k]['advice'] = $product_advice[0]['value'];
      $data[$k]['size_fit'] = $product_size_fit[0]['value'];
      $data[$k]['delivery'] = $product_delivery[0]['value'];

      $data[$k]['rating']['score'] = $product->overall_rating->score;
      $data[$k]['rating']['count'] = $product->overall_rating->count;

      // Loading product variations
      $variations = $product->getVariations();
      foreach ($variations as $key => $variation) {
        $data[$k]['variations'][$key]['variation_id'] = $variation->id();
        $data[$k]['variations'][$key]['title'] = $variation->getTitle();
        $data[$k]['variations'][$key]['sku'] = $variation->getSku();

        $variation_description = $variation->field_description->getValue();
        $data[$k]['variations'][$key]['description'] = $variation_description[0]['value'];

        $data[$k]['variations'][$key]['categories'] = explode(', ', $variation->field_category->getString());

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

        $data[$k]['variations'][$key]['price']['amount'] = number_format($variation->getPrice()->getNumber(), 2);
        $data[$k]['variations'][$key]['price']['currency'] = $variation->getPrice()->getCurrencyCode();

        $data[$k]['variations'][$key]['stock'] = $variation->field_stock_status->value;

        $tags = $variation->field_tags;
        foreach ($tags as $tag) {
          $data[$k]['variations'][$key]['tags'][] = Term::load($tag->target_id)->get('name')->value;
        }
      }
    }

    $response = [
      'status' => 200,
      'type' => 'All Product Info',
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
