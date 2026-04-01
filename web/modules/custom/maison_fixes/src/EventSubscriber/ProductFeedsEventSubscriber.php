<?php

namespace Drupal\maison_fixes\EventSubscriber;

use Drupal\commerce\Context;
use Drupal\commerce_order\PriceCalculatorResult;
use Drupal\commerce_product_feeds\Event\ProductVariationNormalizeEvent;
use Drupal\commerce_store\Entity\Store;
use Drupal\Core\Site\Settings;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\taxonomy\Plugin\views\argument\Taxonomy;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event subscriber for custom product variation normalization.
 */
class ProductFeedsEventSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array
  {
    $events['commerce_product_feeds.product_variation_normalize'] = ['onProductVariationNormalize'];
    return $events;
  }

  /**
   * Normalize product variation data.
   *
   * @param ProductVariationNormalizeEvent $event
   *   The event object.
   */
  public function onProductVariationNormalize(ProductVariationNormalizeEvent $event) {
    $host = Settings::get('host');
    $variation = $event->getProductVariation();

    $commerce_price_calc = \Drupal::service('commerce_order.price_calculator');
    $stores = $variation->getStores();

    // TODO: Add multistore. Now it works only for first store in the list
    $store = array_shift($stores);
//    $adjustment_types = array("tax" => "tax");
    $context = new Context(\Drupal::currentUser(), Store::load($store->id()));
    /** @var PriceCalculatorResult $prices */
    $prices = $commerce_price_calc->calculate($variation, 1, $context);
    $calculated_price = $prices->getCalculatedPrice()->getNumber() . ' ' . $prices->getCalculatedPrice()->getCurrencyCode();

    $image = NULL;
    if (!$variation->get('field_image')->isEmpty()) {
      $image_field = $variation->get('field_image')->getValue();
      if (!empty($image_field[0]['target_id'])) {
        $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]['target_id']);
      }
    }

    $variation_description = '';
    if ($variation->hasField('shodes') && !$variation->get('shodes')->isEmpty()) {
      $variation_description_value = $variation->get('shodes')->first()?->value;
      if (is_string($variation_description_value)) {
        $variation_description = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description_value)));
      }
    }

    $stock_service_manager = \Drupal::service('commerce_stock.service_manager');
    $stock = intval($stock_service_manager->getStockLevel($variation));
    if ($stock > 0) {
      $stock_status = 'in_stock';
    } else {
      $stock_status = 'out_of_stock';
    }

    $categories = $variation->get('field_category')->getValue();
    usort($categories, function($a, $b) {
      return $a['target_id'] - $b['target_id'];
    });
    $category_names = [];
    foreach ($categories as $key => $category) {
      $category_name = Term::load($category['target_id'])->getName();
      $category_names[$key] = $category_name;
    }
    $category_names = implode(' > ', $category_names);

    $feed_data = $event->getValue();
    $feed_data['g:id'] = $variation->getSku();
    $feed_data['g:link'] = str_replace('http://default', $host, $feed_data['g:link']);
    $feed_data['g:price'] = $calculated_price;
    if ($image) {
      $feed_data['g:image_link'] = $host . $image->uri->url;
    }
    $feed_data['g:availability'] = $stock_status;
    $feed_data['g:description'] = $variation_description;
    $feed_data['g:brand'] = $variation->get('manufacturer')->getString();
    $feed_data['g:condition'] = 'new';
    $feed_data['g:product_type'] = $category_names;


    unset($feed_data['id']);
    unset($feed_data['title']);
    unset($feed_data['updated']);

    $event->setValue($feed_data);
  }

}
