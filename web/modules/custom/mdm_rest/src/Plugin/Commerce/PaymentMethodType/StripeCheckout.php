<?php

namespace Drupal\mdm_rest\Plugin\Commerce\PaymentMethodType;

use Drupal\commerce_payment\Entity\PaymentMethodInterface;
use Drupal\commerce_payment\Plugin\Commerce\PaymentMethodType\CreditCard;

/**
 * Provides the Stripe Checkout payment method type.
 *
 * @CommercePaymentMethodType(
 *   id = "stripe",
 *   label = @Translation("Stripe Checkout"),
 *   create_label = @Translation("Stripe"),
 * )
 */
class StripeCheckout extends CreditCard {

  /**
   * {@inheritdoc}
   */
  public function buildLabel(PaymentMethodInterface $payment_method) {
    if ($payment_method->hasField('card_type') && !$payment_method->get('card_type')->isEmpty()) {
      return parent::buildLabel($payment_method);
    }
    return $this->t('Stripe');
  }

}
