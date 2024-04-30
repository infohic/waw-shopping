<?php

namespace Drupal\mdm_rest\Repository;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_payment\Entity\Payment;
use Drupal\commerce_payment\Entity\PaymentMethod;
use Drupal\mdm_rest\Trait\OrderModel;
use Drupal\profile\Entity\Profile;

class OrderRepository
{

  use OrderModel;

  protected Order|null $order;

  public function __construct($id = null)
  {
    $this->order = null;
    if ($id) {
      $this->order = Order::load($id);
    }
  }

  public function setPaymentIntentId($paymentIntentId): void
  {
    $this->order
      ->set('field_payment_intent_id', $paymentIntentId)
      ->save();
  }

  public function setPaypalOrderId($paypalOrderId): void
  {
    $this->order
      ->set('field_paypal_order_id', $paypalOrderId)
      ->save();
  }

  public function findOrderByPaymentIntentId($paymentIntentId)
  {
    $orderStorage = \Drupal::entityTypeManager()->getStorage('commerce_order');
    $orders = $orderStorage->loadByProperties(['field_payment_intent_id' => $paymentIntentId]);
    if (!empty($orders)) {
      return reset($orders);
    }
    return null;
  }

  public function findOrderByPaypalOrderId($paypalOrderId)
  {
    $orderStorage = \Drupal::entityTypeManager()->getStorage('commerce_order');
    $orders = $orderStorage->loadByProperties(['field_paypal_order_id' => $paypalOrderId]);
    if (!empty($orders)) {
      return reset($orders);
    }
    return null;
  }

  public function completeOrderStripe($paymentIntentId = null, $latestCharge = null)
  {
    if (!$this->order) {
      $this->order = $this->findOrderByPaymentIntentId($paymentIntentId);
    }

    if(!$this->order){
      return;
    }

    $this->order->getState()->applyTransitionById('place');
    $this->order->set('cart', 0)
      ->set('state', 'completed')
      ->set('field_payment', 'Stripe')
      ->set('total_paid', $this->order->getTotalPrice())
      ->save();
    $this->attachPaymentToOrder('stripe', $latestCharge);
  }

  public function startPendingOrderManual()
  {
    $this->order->getState()->applyTransitionById('place');
    $this->order->set('cart', 0)
      ->set('state', 'pending')
      ->set('field_payment', 'Cash on Delivery')
      ->save();
    $this->attachPaymentToOrder('manual');
  }

  public function completeOrderPaypal($paypalOrderId = null)
  {
    if (!$this->order) {
      $this->order = $this->findOrderByPaypalOrderId($paypalOrderId);
    }

    $this->order->getState()->applyTransitionById('place');
    $this->order->set('cart', 0)
      ->set('state', 'completed')
      ->set('field_payment', 'Paypal')
      ->set('total_paid', $this->order->getTotalPrice())
      ->save();
    $this->attachPaymentToOrder('paypal', $paypalOrderId);
  }

  public function attachPaymentToOrder($paymentGatewayId, $remoteId = null)
  {
    $payment_gateway = \Drupal::entityTypeManager()
      ->getStorage('commerce_payment_gateway')->load($paymentGatewayId);
    $payment_gateway_plugin = $payment_gateway->getPlugin();
    $current_user = $this->order->getCustomerId();

    if ($paymentGatewayId !== 'manual' && $paymentGatewayId !== 'stripe') {
      $payment_method = PaymentMethod::create([
        'type' => $payment_gateway_plugin->getPluginId(),
        'payment_gateway' => $payment_gateway->id(),
        'reusable' => true,
        'remote_id' => $remoteId,
        'expires' => 0,
        'uid' => $current_user,
        // Other payment method-specific fields.
      ]);
      $payment_method->save();
      $this->order->set('payment_method', $payment_method->id());

      $payment = Payment::create([
        'state' => 'Pending',
        'amount' => $this->order->getTotalPrice(),
        'payment_gateway' => $payment_gateway->id(),
        'order_id' => $this->order->id(),
        'completed' => null,
        'remote_id' => $remoteId,
        'payment_gateway_mode' => $payment_gateway->getPlugin()->getMode(),
        'expires' => 0,
        'uid' => $current_user,
        'payment_method' => $payment_method->id() ? $payment_method->id() : NULL,
      ]);
      $payment->save();

      $this->order->save();
    } else {
      $payment = Payment::create([
        'state' => 'Pending',
        'amount' => $this->order->getTotalPrice(),
        'payment_gateway' => $payment_gateway->id(),
        'order_id' => $this->order->id(),
        'completed' => null,
        'remote_id' => $remoteId,
        'payment_gateway_mode' => $payment_gateway->getPlugin()->getMode(),
        'expires' => 0,
        'uid' => $current_user,
      ]);
      $payment->save();

      $this->order->save();
    }
  }

  /**
   * @return array{
   *   'postal_code': string,
   *    country_code: string,
   *    address_line1: string,
   *    locality: string,
   *    given_name: string,
   *    family_name: string,
   * }
   */
  protected function billingAddressInfo()
  {
    /** @var Profile $billingEntity */
    $billingEntity = $this->order->get('billing_profile')->entity;

    return $this->order->getBillingProfile() ? $billingEntity->get('address')->getValue()[0] : [];
  }

}
