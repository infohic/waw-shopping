<?php

namespace Drupal\maison_fixes\Entity;

if (!class_exists('\Drupal\commerce_invoice\Entity\Invoice')) {
  return;
}

use Drupal\commerce_invoice\Entity\Invoice as BaseInvoice;
use Drupal\commerce_price\Price;

/**
 * Defines the custom invoice entity class.
 */
class CustomInvoice extends BaseInvoice {

  /**
   * Override the existing getSubtotalPrice() function.
   */
  public function getSubtotalPrice()
  {
    /** @var \Drupal\commerce_price\Price $subtotal_price */
    $subtotal_price = NULL;
    foreach ($this->getItems() as $invoice_item) {
      if ($invoice_item_price = $invoice_item->getUnitPrice())
      {
        $adjustments = $invoice_item->getAdjustments();
        foreach ($adjustments as $adjustment) {
          if ($adjustment->getType() === 'tax') {
            $percentage = $adjustment->getPercentage();
            $tax = $percentage + 1;
          }
        }
        $invoice_item_price = $invoice_item_price->divide($tax ?? 1.11);
        $invoice_item_price = New Price(round($invoice_item_price->getNumber(), 2), 'USD');
        $invoice_item_total = $invoice_item_price->multiply($invoice_item->getQuantity());
        $subtotal_price = $subtotal_price ? $subtotal_price->add($invoice_item_total) : $invoice_item_total;
      }
    }
    return $subtotal_price;
  }

  /**
   * Add a getTaxExcludedPrice() function.
   */
  public function getTaxExcludedPrice()
  {
    /** @var \Drupal\commerce_price\Price $subtotal_price */
    /** @var \Drupal\commerce_price\Price $amount */
    /** @var \Drupal\commerce_price\Price $tax */
    $subtotal_price = NULL;
    foreach ($this->getItems() as $invoice_item) {
      if ($invoice_item_price = $invoice_item->getUnitPrice()) {
        $adjustments = $invoice_item->getAdjustments();
        foreach ($adjustments as $adjustment) {
          if ($adjustment->getType() === 'tax') {
            $percentage = $adjustment->getPercentage();
            $tax = $percentage + 1;
          }
          if ($adjustment->getType() == 'promotion') {
            $promotion = $adjustment->getAmount();
          }
        }
        $invoice_item_price = $invoice_item_price->divide($tax ?? 1.11);
        $invoice_item_price = New Price(round($invoice_item_price->getNumber(), 2), 'USD');
        $invoice_item_total = $invoice_item_price->multiply($invoice_item->getQuantity());
        $subtotal_price = $subtotal_price ? $subtotal_price->add($invoice_item_total) : $invoice_item_total;
      }
    }
    $order_adjustments = $this->getAdjustments();
    foreach ($order_adjustments as $order_adjustment) {
      if ($order_adjustment->getType() == 'shipping') {
        $order_amount = $order_adjustment->getAmount();
      }
      if ($order_adjustment->getType() == 'tax') {
        $order_tax = $order_adjustment->getAmount();
      }
    }

    if ($order_amount && $order_tax) {
      $shipping_tax_excluded = $order_amount->subtract($order_tax);
      $subtotal_price = $subtotal_price->add($shipping_tax_excluded);
    } else {
      $shipping_tax_excluded = $order_amount;
      $subtotal_price = $subtotal_price->add($shipping_tax_excluded);
    }

    return $subtotal_price;
  }

  /**
   * {@inheritdoc}
   */
  public function getShippingTaxExcluded()
  {
    /** @var \Drupal\commerce_price\Price $subtotal_price */
    /** @var \Drupal\commerce_price\Price $amount */
    /** @var \Drupal\commerce_price\Price $tax */

    $adjustments = $this->getAdjustments();
    foreach ($adjustments as $adjustment) {
      if ($adjustment->getType() == 'shipping') {
        $amount = $adjustment->getAmount();
      }
      if ($adjustment->getType() == 'tax') {
        $tax = $adjustment->getAmount();
      }
    }

    if ($amount && $tax) {
      $shipping_price = $amount->subtract($tax);
    } else {
      $shipping_price = $amount;
    }

    return $shipping_price;
  }

  /**
   * {@inheritdoc}
   */
  public function getInvoiceState() {
    $state = $this->getState()->getOriginalLabel();

    return $state;
  }
}

