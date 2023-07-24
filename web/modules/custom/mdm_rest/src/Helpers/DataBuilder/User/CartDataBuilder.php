<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\User;


use Drupal;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderDataBuilder;
use Drupal\user\Entity\User;

class CartDataBuilder extends DataBuilder
{

  public function __construct()
  {
    parent::__construct();
    $entityManager = \Drupal::entityTypeManager();
    $user = User::load(Drupal::currentUser()->id());
    $storeDefault = $entityManager->getStorage('commerce_store')->loadDefault();
    $cartProvider = \Drupal::service('commerce_cart.cart_provider');
    $cart = $cartProvider->getCart('default', $storeDefault, $user);
    if ($cart->cart->value && !empty($cart->getItems())) {
      $orderData = OrderDataBuilder::create($cart, TRUE);

      $this->data = $orderData->getData();
    }
  }

}
