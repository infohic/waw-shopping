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
      // 1) Color (natural sort), when field exists.
      $labelA = '';
      if ($variationA->hasField('attribute_color') && !$variationA->get('attribute_color')->isEmpty() && $variationA->get('attribute_color')->entity) {
        $labelA = $variationA->get('attribute_color')->entity->label();
      }
      $labelB = '';
      if ($variationB->hasField('attribute_color') && !$variationB->get('attribute_color')->isEmpty() && $variationB->get('attribute_color')->entity) {
        $labelB = $variationB->get('attribute_color')->entity->label();
      }
      $colorSort = strnatcmp($labelA, $labelB);
      if ($colorSort !== 0) {
        return $colorSort;
      }

      // 2) Capacity (numeric), when field exists.
      $capacityLabelA = '';
      if ($variationA->hasField('attribute_capacity') && !$variationA->get('attribute_capacity')->isEmpty() && $variationA->get('attribute_capacity')->entity) {
        $capacityLabelA = $variationA->get('attribute_capacity')->entity->label();
      }
      $capacityLabelB = '';
      if ($variationB->hasField('attribute_capacity') && !$variationB->get('attribute_capacity')->isEmpty() && $variationB->get('attribute_capacity')->entity) {
        $capacityLabelB = $variationB->get('attribute_capacity')->entity->label();
      }
      preg_match('/\d+(\.\d+)?/', $capacityLabelA, $matchesA);
      preg_match('/\d+(\.\d+)?/', $capacityLabelB, $matchesB);
      $numericValueA = isset($matchesA[0]) ? (float) $matchesA[0] : 0;
      $numericValueB = isset($matchesB[0]) ? (float) $matchesB[0] : 0;
      $capacitySort = $numericValueA <=> $numericValueB;
      if ($capacitySort !== 0) {
        return $capacitySort;
      }

      // 3) Quantity (descending), when field exists.
      $quantityA = 0;
      if ($variationA->hasField('quantity') && !$variationA->get('quantity')->isEmpty()) {
        $quantityA = (float) $variationA->get('quantity')->value;
      }
      $quantityB = 0;
      if ($variationB->hasField('quantity') && !$variationB->get('quantity')->isEmpty()) {
        $quantityB = (float) $variationB->get('quantity')->value;
      }
      return $quantityB <=> $quantityA;
    });

    $product->set('variations', $variations);

  }
}
