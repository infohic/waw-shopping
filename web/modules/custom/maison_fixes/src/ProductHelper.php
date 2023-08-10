<?php

namespace Drupal\maison_fixes;

use Drupal\commerce\Context;
use Drupal\commerce_order\Adjustment;
use Drupal\commerce_product\Entity\ProductInterface;
use Drupal\commerce_store\Entity\Store;
use Drupal\Core\Database\Database;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;

class ProductHelper
{
  /**
   * Get default variation from product page
   * @return |null
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public static function getDefaultVariation()
  {
    $current_route = \Drupal::routeMatch();
    $variation = $current_route->getParameter('commerce_product_variation') ?? null;
    foreach ($current_route->getParameters() as $param) {
      if ($param instanceof ProductInterface) {
        $product = $param;

        $variation_storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
        $variation = $variation_storage->loadFromContext($product);
        return $variation;
      }
    }
    return $variation;
  }
}
