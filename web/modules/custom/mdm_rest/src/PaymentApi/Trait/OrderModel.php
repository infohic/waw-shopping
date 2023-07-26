<?php

namespace Drupal\mdm_rest\PaymentApi\Trait;

use Drupal\commerce_order\Entity\Order;
use Drupal\profile\Entity\Profile;

trait OrderModel
{
  protected Order|null $order;

  public function getId()
  {
    return $this->order->id();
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

  public function getBillingPostCode(): string
  {
    return $this->billingAddressInfo()['postal_code'];
  }

  public function getBillingCountry(): string
  {
    return $this->billingAddressInfo()['country_code'];
  }

  public function getBillingAddress1(): string
  {
    return $this->billingAddressInfo()['address_line1'];
  }

  public function getBillingCity(): string
  {
    return $this->billingAddressInfo()['locality']; //TODO: check city address
  }

  public function getBillingCustomerFirstName(): string
  {
    return $this->billingAddressInfo()['given_name'];
  }

  public function getBillingCustomerLastName(): string
  {
    return $this->billingAddressInfo()['family_name'];
  }

  public function getBillingCustomerFullName(): string
  {
    return $this->getBillingCustomerFirstName() . ' ' . $this->getBillingCustomerLastName();
  }

  public function getShippingPostCode(): string
  {
    return $this->shippingAddressInfo()['postal_code'];
  }

  public function getShippingCountry(): string
  {
    return $this->shippingAddressInfo()['country_code'];
  }

  public function getShippingAddress1(): string
  {
    return $this->shippingAddressInfo()['address_line1'];
  }

  public function getShippingCity(): string
  {
    return $this->shippingAddressInfo()['locality']; //TODO: check city address
  }

  public function getShippingCustomerFirstName(): string
  {
    return $this->shippingAddressInfo()['given_name'];
  }

  public function getShippingCustomerLastName(): string
  {
    return $this->shippingAddressInfo()['family_name'];
  }

  public function getShippingCustomerFullName(): string
  {
    return $this->getShippingCustomerFirstName() . ' ' . $this->getShippingCustomerLastName();
  }

  public function getBillingPhone()
  {
    if ($this->order->getBillingProfile()) {
      return $this->order->get('billing_profile')->entity->get('field_phone')->value;
    } else {
      return null;
    }
  }

  public function getShippingPhone()
  {
    if ($shippingProfile = $this->order->shipments->first()->entity->getShippingProfile()) {
      return $shippingProfile->get('field_phone')->value;
    } else {
      return null;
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
    if ($this->order->getBillingProfile()) {
      /** @var Profile $billingEntity */
      $billingEntity = $this->order->get('billing_profile')->entity;

      return $billingEntity->get('address')->getValue()[0];
    }
    return [];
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
  protected function shippingAddressInfo()
  {
    if ($shippingProfile = $this->order->get('shipments')->first()->entity->getShippingProfile()) {
      return $shippingProfile->get('address')->getValue()[0];
    }
    return [];
  }

  public function getEmail(): string
  {
    return $this->order->getCustomer()->getEmail();
  }

}
