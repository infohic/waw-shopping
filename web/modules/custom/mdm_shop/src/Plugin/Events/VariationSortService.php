<?php

namespace Drupal\mdm_shop\Plugin\Events;

use Drupal\Core\Entity\EntityTypeManagerInterface;

class VariationSortService {

  protected $entityTypeManager;

  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->entityTypeManager = $entityTypeManager;
  }

  public function reorderVariations($product) {
    $variations = $product->get('variations')->referencedEntities();

    usort($variations, function ($variationA, $variationB) {
      // Sorting based on attribute_color (natural sort)
      $labelA = $variationA->get('attribute_color')->entity ? $variationA->get('attribute_color')->entity->label() : '';
      $labelB = $variationB->get('attribute_color')->entity ? $variationB->get('attribute_color')->entity->label() : '';
      $colorSort = strnatcmp($labelA, $labelB);

      if ($colorSort !== 0) {
        return $colorSort;
      }
    });

    usort($variations, function ($variationA, $variationB) {
      // Sorting based on attribute_weight (numeric sort)
      $labelA = $variationA->get('attribute_netweight')->entity ? $variationA->get('attribute_netweight')->entity->label() : '';
      $labelB = $variationB->get('attribute_netweight')->entity ? $variationB->get('attribute_netweight')->entity->label() : '';
      preg_match('/\d+(\.\d+)?/', $labelA, $matchesA);
      preg_match('/\d+(\.\d+)?/', $labelB, $matchesB);
      $numericValueA = isset($matchesA[0]) ? (float) $matchesA[0] : 0;
      $numericValueB = isset($matchesB[0]) ? (float) $matchesB[0] : 0;
      $capacitySort = $numericValueA <=> $numericValueB;

      if ($capacitySort !== 0) {
        return $capacitySort;
      }

    });

    usort($variations, function ($variationA, $variationB) {

      // Sorting based on quantity (numeric sort)
      $quantityA = $variationA->get('quantity')->value;
      $quantityB = $variationB->get('quantity')->value;

      return $quantityB <=> $quantityA;
    });

    $product->set('variations', $variations);

  }
}
