<?php

namespace Drupal\maison_fixes\Controller;

use Drupal\commerce_product\Entity\Product;
use Drupal\Core\Controller\ControllerBase;
use Drupal\file\Entity\File;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_tax\Entity\TaxType;

/**
 * Controller for getting data from variationId
 */
class VariationController extends ControllerBase {

  /**
   * load data by product variation and attribute .
   */
  public function loadVariation(Request $request) {
    $product_id = $request->request->get('product_id');
    $attribute_field = $request->request->get('attribute_field');
    $attribute_value = $request->request->get('attributes');

    if (!$product_id || !$attribute_field || !$attribute_value) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid data'], 400);
    }

    $product = Product::load($product_id);
    if (!$product) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Product not found'], 404);
    }

    $variations = $product->getVariations();
    foreach ($variations as $variation) {
      if ($variation->hasField($attribute_field) && $variation->get($attribute_field)->target_id === $attribute_value) {
        $currency_formatter = \Drupal::service('commerce_price.currency_formatter');
        $final_price = $variation->get('field_final_price')->getValue();
        if ($variation->get('field_final_price') !== null) {
          $variation_price_original = $currency_formatter->format($final_price[0]["number"], $final_price[0]["currency_code"]);
        }

        $tax_type = TaxType::load('custom_vat');
        if ($tax_type) {
          $plugin = $tax_type->getPlugin();
          $zones = $plugin->buildZones();
          $zone = reset($zones);
          $rates = $zone->getRates();
          $rate_amount = reset($rates);
          $percentage = $rate_amount->getPercentage();
          if ($variation->get('price') !== null) {
            $base_price = $variation->get('price')->first()->toPrice();
            $tax_amount = $percentage->calculateTaxAmount($base_price, FALSE);
            $price_with_tax = $base_price->add($tax_amount);
            $price_number   = (float) $price_with_tax->getNumber();
            $price_currency = $price_with_tax->getCurrencyCode();
            $rounded_number = round($price_number, 2);
            $variation_price = $currency_formatter->format($rounded_number, $price_currency);

            //Calculation of discount_percent
            $final_price_number = (float) $final_price[0]["number"];
            $discount_calc = $price_number/$final_price_number*100;
            $discount_percent = round(100 - $discount_calc);
          }
        }

        $variation_url = $variation->toUrl()->toString();
        $first_gallery_item = $variation->get('field_gallery')->first();
        if ($first_gallery_item) {
          $value = $first_gallery_item->getValue();
          if (!empty($value['target_id'])) {
            $fid = $value['target_id'];
            $file = File::load($fid);
            if ($file) {
              $uri = $file->getFileUri();
              $responsive_build = [
                '#theme' => 'responsive_image',
                '#responsive_image_style_id' => 'mobile_product',
                '#uri' => $uri,
                '#attributes' => [],
              ];
              $image_html_gallery = \Drupal::service('renderer')->renderRoot($responsive_build);
              if (strpos($variation_url, '<a') === false) {
                $image_html_gallery = '<a href="' . $variation_url . '">' . $image_html_gallery . '</a>';
              }
            }
          }
        }

        $field_image = $variation->get('field_image');
        if ($field_image) {
          $value_image = $field_image->getValue();
          if (!empty($value_image[0]['target_id'])) {
            $fid_image = $value_image[0]['target_id'];
            $file_image = File::load($fid_image);
            if ($file_image) {
              $uri_image = $file_image->getFileUri();
              $responsive_build_image = [
                '#theme' => 'responsive_image',
                '#responsive_image_style_id' => 'mobile_product',
                '#uri' => $uri_image,
                '#attributes' => [],
              ];
              $image_html = \Drupal::service('renderer')->renderRoot($responsive_build_image);
              if (strpos($variation_url, '<a') === false) {
                $image_html = '<a href="' . $variation_url . '">' . $image_html . '</a>';
              }
            }
          }
        }

        return new JsonResponse([
          'success' => TRUE,
          'variation_id' => $variation->id(),
          'title' => $variation->getTitle(),
          'image' => $variation->get('field_image')->entity->createFileUrl(),
          'price' => $variation_price,
          'price_original' => $variation_price_original,
          'main_image' => $image_html,
          'gallery_image' => $image_html_gallery,
          'discount_percent' => $discount_percent,
        ]);
      }
    }

    return new JsonResponse(['success' => FALSE, 'message' => 'No matching variation found'], 404);
  }
}
