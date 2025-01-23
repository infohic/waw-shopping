<?php

namespace Drupal\maison_fixes\Controller;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Drupal\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class AjaxUpdateQuantityCart extends ControllerBase {

  protected $cartManager;
  protected $cartProvider;

  public function __construct(CartManagerInterface $cart_manager, CartProviderInterface $cart_provider) {
    $this->cartManager = $cart_manager;
    $this->cartProvider = $cart_provider;
  }

  public static function create(ContainerInterface|\Symfony\Component\DependencyInjection\ContainerInterface $container) {
    return new static(
      $container->get('commerce_cart.cart_manager'),
      $container->get('commerce_cart.cart_provider')
    );
  }

  public function updateCartQuantity(Request $request) {
    $data = json_decode($request->getContent(), TRUE);

    if (isset($data['product_id'], $data['quantity'])) {
      $product_id = $data['product_id'];
      $quantity = $data['quantity'];

      $cart = $this->cartProvider->getCart('default');
      if ($cart) {
        $order_items = $cart->get('order_items')->referencedEntities();
        $order_item = NULL;
        foreach ($order_items as $item) {
          if ($item->id() == $product_id) {
            $order_item = $item;
            $order_item->setQuantity($quantity);
            $order_item->save();
            break;
          }
        }

        if ($order_item) {
          $this->cartManager->updateOrderItem($cart, $order_item);
          $cart->save();
        }

        if ($cart->getTotalPrice() !== NULL) {
          $total_price = $cart->getTotalPrice();
          $currency_formatter = \Drupal::service('commerce_price.currency_formatter');
          $formatted_price = $currency_formatter->format($total_price->getNumber(), $total_price->getCurrencyCode());
          $adjustment_sum = NULL;
          $quantity_sum = NULL;
          foreach ($order_items as $item_adjust) {
            $quantity_item = $item_adjust->getQuantity();
            $quantity_sum = $quantity_item + $quantity_sum;
            $adjustment_item = $item_adjust->getAdjustments();
            $adjustment_item_amount = $adjustment_item[0]->getAmount();
            $adjustment_currency = $adjustment_item_amount->getCurrencyCode();
            $adjustment_item_num = $adjustment_item_amount->getNumber();
            $adjustment_sum = $adjustment_item_num + $adjustment_sum;
          }
          $adjustment_formatted = $currency_formatter->format($adjustment_sum, $adjustment_currency);
        }

        $response = new JsonResponse([
          'status' => 'success',
          'quantity_item' => $quantity_sum,
          'quantity_update_item' => $quantity,
          'total_price' => $formatted_price,
          'adjustment' => $adjustment_formatted,
        ]);

        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
      }
    }

    return new JsonResponse([
      'status' => 'error',
      'message' => 'Invalid request.',
    ], 400);
  }
}
