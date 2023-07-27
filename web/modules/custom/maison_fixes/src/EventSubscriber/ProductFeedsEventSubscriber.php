<?php

namespace Drupal\maison_fixes\EventSubscriber;

use Drupal\commerce_product_feeds\Event\ProductVariationNormalizeEvent;
use Drupal\Core\Site\Settings;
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

    $image_field = $variation->field_image;
    $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);

    $variation_description = $variation->get('description')->getValue();
    $variation_description = trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));

    $feed_data = $event->getValue();
    $feed_data['id'] = str_replace('http://default', $host, $feed_data['id']);
    $feed_data['g:link'] = str_replace('http://default', $host, $feed_data['g:link']);
    $feed_data['g:image_link'] = $host . $image->uri->url;
    $feed_data['g:availability'] = 'in_stock';
    $feed_data['g:mpn'] = $variation->get('mpn')->getString();
    $feed_data['description'] = $variation_description;


    $event->setValue($feed_data);
  }

}
