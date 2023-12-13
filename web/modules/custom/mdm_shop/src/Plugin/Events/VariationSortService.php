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
      if ($variationA->get('attribute_color')->entity !== NULL && $variationB->get('attribute_color')->entity !== NULL) {
        $labelA = $variationA->get('attribute_color')->entity->label();
        $labelB = $variationB->get('attribute_color')->entity->label();
        $colorSort = strnatcmp($labelA, $labelB);
        if ($colorSort !== 0) {
          return $colorSort;
        }
      }


      // Sorting based on attribute_capacity (numeric sort)
      if ($variationA->get('attribute_capacity')->entity !== NULL && $variationB->get('attribute_capacity')->entity !== NULL) {
        $labelA = $variationA->get('attribute_capacity')->entity->label();
        $labelB = $variationB->get('attribute_capacity')->entity->label();

        preg_match('/\d+(\.\d+)?/', $labelA, $matchesA);
        preg_match('/\d+(\.\d+)?/', $labelB, $matchesB);

        $numericValueA = isset($matchesA[0]) ? (float)$matchesA[0] : 0;
        $numericValueB = isset($matchesB[0]) ? (float)$matchesB[0] : 0;

        $capacitySort = $numericValueA <=> $numericValueB;
        if ($capacitySort !== 0) {
          return $capacitySort;
        }
      }

      // Sorting based on quantity (placing '0' values at the end)
      $quantityA = $variationA->get('quantity')->value;
      $quantityB = $variationB->get('quantity')->value;

      if ($quantityA == 0 && $quantityB != 0) {
        return 1;
      } elseif ($quantityA != 0 && $quantityB == 0) {
        return -1;
      } else {
        return strcmp($quantityA, $quantityB);
      }
    });

    $product->set('variations', $variations);
  }
}
