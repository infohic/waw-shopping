<?php

namespace Drupal\commerce_product_feeds\Normalizer;

use Drupal\serialization\Normalizer\NormalizerBase;

/**
 * Base class for normalizers involved in producing a commerce product feed.
 */
abstract class CommerceProductFeedsNormalizerBase extends NormalizerBase {

  /**
   * Asserts object is supported at runtime.
   *
   * @param mixed $object
   *   Object to validate.
   * @param string $format
   *   Supported format.
   */
  protected function assertNormalizerObject(mixed $object, ?string $format = NULL) {
    $supported_classes_or_interfaces = array_keys(
      array_filter(
        $this->getSupportedTypes(
          $format,
        ),
        function ($enabled): bool {
          return $enabled;
        }
      )
    );

    foreach ($supported_classes_or_interfaces as $supported_class) {
      if ($object instanceof $supported_class) {
        return;
      }
    }

    throw new \InvalidArgumentException(sprintf(
      'Expected instance of one of [%s], got [%s]',
      implode(', ', $supported_classes_or_interfaces),
      get_class($object),
    ));
  }

}
