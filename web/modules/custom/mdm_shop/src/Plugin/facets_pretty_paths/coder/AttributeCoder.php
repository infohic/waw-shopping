<?php

namespace Drupal\mdm_shop\Plugin\facets_pretty_paths\coder;

use Drupal\commerce_product\Entity\ProductAttributeValue;
use Drupal\facets_pretty_paths\Coder\CoderPluginBase;

/**
 * Banana facets pretty paths coder.
 *
 * @FacetsPrettyPathsCoder(
 *   id = "attribute_coder",
 *   label = @Translation("Attribute name + id"),
 *   description = @Translation("Use attribute name with attribute id, e.g. /color/<strong>blue-2</strong>")
 * )
 */
class AttributeCoder extends CoderPluginBase {

  /**
   * Encode an id into an alias.
   *
   * @param string $id
   *   An entity id.
   *
   * @return string
   *   An alias.
   */
  public function encode($id) {
    if ($attribute = ProductAttributeValue::load($id)) {
      $name = $attribute->get('name')->value;
      $name = \Drupal::service('pathauto.alias_cleaner')->cleanString($name);
      return $name . '-' . $id;
    }
    return $id;
  }

  /**
   * Decodes an alias back to an id.
   *
   * @param string $alias
   *   An alias.
   *
   * @return string
   *   An id.
   */
  public function decode($alias) {
    $exploded = explode('-', $alias);
    $id = array_pop($exploded);

    return $id;
  }

}
