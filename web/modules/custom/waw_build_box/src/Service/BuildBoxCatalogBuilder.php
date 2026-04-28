<?php

namespace Drupal\waw_build_box\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\taxonomy\Entity\Term;

class BuildBoxCatalogBuilder {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected ConfigFactoryInterface $configFactory,
  ) {}

  public function build(): array {

    $config = $this->configFactory->get('waw_build_box.settings');
    $boxIds = $config->get('box_variation_ids') ?: [];
    $itemIds = $config->get('item_variation_ids') ?: [];

    return [
      'steps' => ['Box', 'Products', 'Personalize', 'Delivery', 'Review'],
      'categories' => array_values(array_unique(array_merge(['All'], $this->getCategories($itemIds)))),
      'boxes' => $this->loadVariationData($boxIds),
      'products' => $this->loadVariationData($itemIds),
      'currency' => $config->get('currency') ?: '$',
      'deliverySlots' => $config->get('delivery_slots') ?: [],
      'deliveryLeadDays' => (int) ($config->get('delivery_lead_days') ?? 1),
    ];
  }

  protected function getCategories(array $variationIds): array {
    $categories = [];
    foreach ($this->loadVariationEntities($variationIds) as $variation) {
      foreach ($this->getCategoryData($variation) as $cat) {
        $categories[] = $cat['name'];
      }
    }
    return $categories;
  }

  /**
   * Returns [['id' => tid, 'name' => term name], ...] from field_category.
   */
  protected function getCategoryData(ProductVariationInterface $variation): array {
    $category_data = [];
    if (!$variation->hasField('field_category') || $variation->get('field_category')->isEmpty()) {
      return $category_data;
    }
    foreach ($variation->field_category->getValue() as $count => $category_info) {
      $term = Term::load($category_info['target_id']);
      if ($term) {
        $category_data[$count]['id'] = $category_info['target_id'];
        $category_data[$count]['name'] = $term->get('name')->value;
      }
    }
    return array_values($category_data);
  }

  protected function loadVariationData(array $variationIds): array {
    return array_map(fn(ProductVariationInterface $variation) => $this->normalizeVariation($variation), $this->loadVariationEntities($variationIds));
  }

  protected function loadVariationEntities(array $variationIds): array {
    if (!$variationIds) {
      return [];
    }
    $entities = $this->entityTypeManager->getStorage('commerce_product_variation')->loadMultiple($variationIds);
    return array_values(array_filter($entities, fn($entity) => $entity instanceof ProductVariationInterface));
  }

  protected function normalizeVariation(ProductVariationInterface $variation): array {
    $price = NULL;

    if ($variation->hasField('field_final_price') && !$variation->get('field_final_price')->isEmpty()) {
      $price_item = $variation->get('field_final_price')->first();
      if ($price_item) {
        $price = new \Drupal\commerce_price\Price(
          $price_item->get('number')->getValue(),
          $price_item->get('currency_code')->getValue()
        );
      }
    }

    if ($price === NULL) {
      $price = $variation->getPrice();
    }

    $categories = $this->getCategoryData($variation);

    $product = $variation->getProduct();
    $url = $product
      ? $product->toUrl('canonical', ['absolute' => TRUE])->toString() . '?v=' . $variation->id()
      : '';

    return [
      'id' => $variation->id(),
      'sku' => $variation->getSku(),
      'name' => $variation->label(),
      'category' => !empty($categories) ? $categories[0]['name'] : 'Extras',
      'categories' => $categories,
      'price' => round((float) $price?->getNumber(), 2),
      'image' => $this->resolveImageUrl($variation),
      'url' => $url,
      'icon' => $variation->hasField('field_box_icon') && !$variation->get('field_box_icon')->isEmpty() ? $variation->get('field_box_icon')->value : '🎁',
      'desc' => $variation->hasField('field_short_description') && !$variation->get('field_short_description')->isEmpty() ? trim(preg_replace('/\s+/', ' ', strip_tags($variation->get('field_short_description')->value))) : '',
      'size' => $variation->hasField('attribute_box_size') && !$variation->get('attribute_box_size')->isEmpty() ? $variation->get('attribute_box_size')->entity->label() : '',
      'is_age_restricted' => $variation->hasField('field_age_restricted') && !$variation->get('field_age_restricted')->isEmpty() ? (bool) $variation->get('field_age_restricted')->value : FALSE,
      'is_box' => $variation->bundle() === 'gift_box',
      'enable_as_gift' => $variation->hasField('field_enable_as_gift') && !$variation->get('field_enable_as_gift')->isEmpty() ? (bool) $variation->get('field_enable_as_gift')->value : FALSE,
      'volume_unit' => $variation->hasField('field_volume_unit') && !$variation->get('field_volume_unit')->isEmpty() ? (float) $variation->get('field_volume_unit')->value : NULL,
    ];
  }

  /**
   * Resolves field_image on a variation to an absolute public URL.
   */
  protected function resolveImageUrl(ProductVariationInterface $variation): string {
    if (!$variation->hasField('field_image') || $variation->get('field_image')->isEmpty()) {
      return '';
    }
    $value = $variation->get('field_image')->first();
    if (!$value) {
      return '';
    }
    $fid = $value->get('target_id')->getValue();
    if (!$fid) {
      return '';
    }
    /** @var \Drupal\file\Entity\File $file */
    $file = $this->entityTypeManager->getStorage('file')->load($fid);
    if (!$file) {
      return '';
    }
    return \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
  }

}
