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
    $product_id =  (int) $product_id;
    $product = Product::load($product_id);
    $product_body = $product->body->getValue();
    $product_advice = $product->field_advice->getValue();
    $product_size_fit = $product->field_size_fit->getValue();
    $product_delivery = $product->field_delivery->getValue();

    $data['id'] = $product->product_id->getString();
    $data['title'] = $product->title->getString();
    $data['body'] = $product_body[0]['value'];
    $data['advice'] = $product_advice[0]['value'];
    $data['size_fit'] = $product_size_fit[0]['value'];
    $data['delivery'] = $product_delivery[0]['value'];
    $data['rating'] = $product->overall_rating->getValue();

    $variations = $product->getVariations();
    foreach ($variations as $key => $variation) {
      $data['variations'][$key]['variation_id'] = $variation->id();
      $data['variations'][$key]['title'] = $variation->getTitle();
      $data['variations'][$key]['sku'] = $variation->getSku();

      $variation_description = $variation->field_description->getValue();
      $data['variations'][$key]['description'] = $variation_description[0]['value'];

      $data['variations'][$key]['categories'] = explode(', ', $variation->field_category->getString());

      $image_field = $variation->field_image;
      $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);
      $data['variations'][$key]['image'] = $image->uri->url;

      $gallery_field = $variation->field_gallery;
      if (count($gallery_field) === 0) {
        $data['variations'][$key]['gallery'] = null;
      } else {
        foreach ($gallery_field as $gallery) {
          $item = \Drupal::entityTypeManager()->getStorage('file')->load($gallery->target_id);
          $data['variations'][$key]['gallery'][] = $item->uri->url;
        }
      }

      $color = $variation->getAttributeValue('attribute_color');
      $data['variations'][$key]['color']['name'] = $color->name->value;
      $data['variations'][$key]['color']['code'] = $color->field_color->color;

      $size = $variation->getAttributeValue('attribute_size');
      $data['variations'][$key]['size'] = $size->name->value;

      $material = $variation->getAttributeValue('attribute_material');
      $data['variations'][$key]['material'] = $material->name->value;

      $occasion = $variation->getAttributeValue('attribute_occasion');
      $data['variations'][$key]['occasion'] = $occasion->name->value;

      $style = $variation->getAttributeValue('attribute_style');
      $data['variations'][$key]['style'] = $style->name->value;

      $data['variations'][$key]['price']['amount'] = $variation->getPrice()->getNumber();
      $data['variations'][$key]['price']['currency'] = $variation->getPrice()->getCurrencyCode();

      $data['variations'][$key]['stock']= $variation->field_stock_status->value;

      $tags = $variation->field_tags;
      foreach ($tags as $tag) {
        $data['variations'][$key]['tags'][] = Term::load($tag->target_id)->get('name')->value;
      }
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
