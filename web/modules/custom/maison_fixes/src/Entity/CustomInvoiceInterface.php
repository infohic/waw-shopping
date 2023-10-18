<?php

namespace Drupal\maison_fixes\Entity;

use Drupal\commerce_invoice\Entity\InvoiceInterface as BaseInvoiceInterface;

/**
 * Defines the custom invoice entity class.
 */
interface CustomInvoiceInterface extends BaseInvoiceInterface {

  public function getTaxExcludedPrice();

  /**
   * Recalculates the invoice total price.
   *
   * @return $this
   */

  public function getShippingTaxExcluded();

  /**
   * Get the invoice shipping price tax excluded.
   *
   * @return $this
   */

  public function getInvoiceState();

  /**
   * Get the invoice state.
   *
   * @return $this
   */

}

