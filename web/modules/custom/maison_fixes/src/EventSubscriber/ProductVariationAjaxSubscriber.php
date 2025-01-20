<?php

namespace Drupal\maison_fixes\EventSubscriber;

use Drupal\commerce_product\Event\ProductVariationAjaxChangeEvent;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\file\Entity\File;
use Drupal\image\Entity\ImageStyle;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Subscribes to the ProductVariationAjaxChangeEvent to modify AJAX response.
 */
class ProductVariationAjaxSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array
  {
    $events['commerce_product.commerce_product_variation.ajax_change'] = ['onAjaxChange'];
    return $events;
  }

  /**
   * Responds to the product variation AJAX change event.
   *
   * @param \Drupal\commerce_product\Event\ProductVariationAjaxChangeEvent $event
   *   The event.
   */
  public function onAjaxChange(ProductVariationAjaxChangeEvent $event) {
    $response = $event->getResponse();
    $productId = $event->getProductVariation()->getProductId();
    $selector = '.product--variation-field--variation_field_gallery__' . $productId;
    $prodactAjaxClass = 'product--variation-field--variation_field_gallery__' . $productId;
    $productVariation = $event->getProductVariation();
    $gallery = $productVariation->get('field_gallery')->getValue();
    $file_url_generator = \Drupal::service('file_url_generator');
    $new_content .= '<div class="field-gallery ' . $prodactAjaxClass . '">';
    foreach ($gallery as $item) {
      $file_id = $item['target_id'];
      $file = File::load($file_id);
      if ($file) {
        $image_style = ImageStyle::load('webp_product_page_560x850');
        if ($image_style) {
          $image_url = $image_style->buildUrl($file->getFileUri());
          $new_content .= '  <div class="slider-thumbnail">';
          $new_content .= '    <img src="' . $image_url . '">';
          $new_content .= '  </div>';
        }
      }
    }
    $new_content .= '  </div>';

    $response->addCommand(new ReplaceCommand($selector, $new_content));
  }
}
