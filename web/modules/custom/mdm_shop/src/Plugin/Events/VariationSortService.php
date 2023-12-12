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

      usort($variations, function ($b, $a) {
        return strcmp($a->get('quantity')->value, $b->get('quantity')->value);
      });
      $product->set('variations', $variations);
    }
}
