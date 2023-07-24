<?php

namespace Drupal\mdm_rest\PaymentApi\Repository;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_payment\Entity\Payment;
use Drupal\Component\Datetime\Time;
use Drupal\profile\Entity\Profile;

class OrderRepository
{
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

  public function getId()
  {
    return $this->order->id();
  }

  public function setPaypalOrderId($paypalOrderId): void
  {
    $this->order
      ->set('field_paypal_order_id', $paypalOrderId)
      ->save();
  }

  public function getAmountInCents(): int
  {
    return (int)$this->order->getTotalPrice()->getNumber() * 100;
  }

  public function getAmount(): float
  {
    return (float)$this->order->getTotalPrice()->getNumber();
  }

  public function getCurrency(): string
  {
    return $this->order->getTotalPrice()->getCurrencyCode();
  }

  public function getPostCode(): string
  {
    return $this->billingAddressInfo()['postal_code'];
  }

  public function getCountry(): string
  {
    return $this->billingAddressInfo()['country_code'];
  }

  public function getAddress1(): string
  {
    return $this->billingAddressInfo()['address_line1'];
  }

  public function getCity(): string
  {
    return $this->billingAddressInfo()['locality']; //TODO: check city address
  }

  public function getCustomerFirstName(): string
  {
    return $this->billingAddressInfo()['given_name'];
  }

  public function getCustomerLastName(): string
  {
    return $this->billingAddressInfo()['family_name'];
  }

  public function getCustomerFullName(): string
  {
    return $this->getCustomerFirstName() . ' ' . $this->getCustomerLastName();
  }

  public function getPhone(): string
  {
    return $this->order->get('billing_profile')->entity->get('field_mobile_number')->value;
  }

  public function getEmail(): string
  {
    return $this->order->getCustomer()->getEmail();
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
      ->set('total_paid', $this->order->getTotalPrice())
      ->save();
    $this->attachPaymentToOrder('stripe', $latestCharge);
  }

  public function startPendingOrderManual()
  {
    $this->order->getState()->applyTransitionById('place');
    $this->order->set('cart', 0)
      ->set('state', 'pending')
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
      ->set('total_paid', $this->order->getTotalPrice())
      ->save();
    $this->attachPaymentToOrder('paypal', $paypalOrderId);
  }

  public function attachPaymentToOrder($paymentGatewayId, $remoteId = null)
  {
    $payment_gateway = \Drupal::entityTypeManager()
      ->getStorage('commerce_payment_gateway')->load($paymentGatewayId);
    $current_user = $this->order->getCustomerId();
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
  protected function billingAddressInfo(): array
  {
    /** @var Profile $billingEntity */
    $billingEntity = $this->order->get('billing_profile')->entity;

    return $billingEntity->get('address')->getValue()[0];
  }

}
