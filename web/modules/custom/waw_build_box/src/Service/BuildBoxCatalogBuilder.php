<?php

namespace Drupal\waw_build_box\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\commerce_product\Entity\ProductVariationInterface;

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
      'currency' => $config->get('currency') ?: 'USD',
      'deliveryFee' => (float) ($config->get('delivery_fee') ?: 8),
    ];
  }

  protected function getCategories(array $variationIds): array {
    $categories = [];
    foreach ($this->loadVariationEntities($variationIds) as $variation) {
      if ($variation->hasField('field_gift_category') && !$variation->get('field_gift_category')->isEmpty()) {
        $categories[] = $variation->get('field_gift_category')->entity->label();
      }
    }
    return $categories;
  }

  protected function loadVariationData(array $variationIds): array {
    return array_map(fn(ProductVariationInterface $variation) => $this->normalizeVariation($variation), $this->loadVariationEntities($variationIds));
  }

  protected function loadVariationEntities(array $variationIds): array {
    if (!$variationIds) {
      return [];
    }
    $entities = $this->entityTypeManager->getStorage('commerce_product_variation')->loadMultiple($variationIds);
    // Return all selected variation entities. Some custom variation classes
    // do not expose active/status in a consistent way.
    return array_values(array_filter($entities, fn($entity) => $entity instanceof ProductVariationInterface));
  }

  protected function normalizeVariation(ProductVariationInterface $variation): array {
    $price = $variation->getPrice();
    return [
      'id' => $variation->id(),
      'sku' => $variation->getSku(),
      'name' => $variation->label(),
      'category' => $variation->hasField('field_gift_category') && !$variation->get('field_gift_category')->isEmpty() ? $variation->get('field_gift_category')->entity->label() : 'Extras',
      'price' => (float) $price?->getNumber(),
      'currency_code' => $price?->getCurrencyCode(),
      'icon' => $variation->hasField('field_box_icon') && !$variation->get('field_box_icon')->isEmpty() ? $variation->get('field_box_icon')->value : '🎁',
      'desc' => $variation->hasField('field_short_description') && !$variation->get('field_short_description')->isEmpty() ? $variation->get('field_short_description')->value : '',
      'size' => $variation->hasField('attribute_box_size') && !$variation->get('attribute_box_size')->isEmpty() ? $variation->get('attribute_box_size')->entity->label() : '',
      'is_age_restricted' => $variation->hasField('field_age_restricted') && !$variation->get('field_age_restricted')->isEmpty() ? (bool) $variation->get('field_age_restricted')->value : FALSE,
      'is_box' => $variation->bundle() === 'gift_box',
    ];
  }

}
