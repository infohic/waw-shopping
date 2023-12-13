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
      $attributeA = $variationA->get('attribute_color')->entity;
      $attributeB = $variationB->get('attribute_color')->entity;

      if (!$attributeA || !$attributeB) {
        return 0;
      }

      $labelA = $attributeA->label();
      $labelB = $attributeB->label();

      preg_match('/\d+(\.\d+)?/', $labelA, $matchesA);
      preg_match('/\d+(\.\d+)?/', $labelB, $matchesB);

      $numericValueA = isset($matchesA[0]) ? (float)$matchesA[0] : 0;
      $numericValueB = isset($matchesB[0]) ? (float)$matchesB[0] : 0;

      return $numericValueA <=> $numericValueB;
    });

    usort($variations, function ($variationA, $variationB) {
      $attributeA = $variationA->get('attribute_capacity')->entity;
      $attributeB = $variationB->get('attribute_capacity')->entity;

      if (!$attributeA || !$attributeB) {
        return 0;
      }

      $labelA = $attributeA->label();
      $labelB = $attributeB->label();

      preg_match('/\d+(\.\d+)?/', $labelA, $matchesA);
      preg_match('/\d+(\.\d+)?/', $labelB, $matchesB);

      $numericValueA = isset($matchesA[0]) ? (float)$matchesA[0] : 0;
      $numericValueB = isset($matchesB[0]) ? (float)$matchesB[0] : 0;

      return $numericValueA <=> $numericValueB;
    });

    usort($variations, function ($a, $b) {
      $quantityA = $a->get('quantity')->value;
      $quantityB = $b->get('quantity')->value;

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
