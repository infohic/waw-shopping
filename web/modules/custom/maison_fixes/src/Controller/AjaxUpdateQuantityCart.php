<?php

namespace Drupal\maison_fixes\Controller;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Drupal\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\maison_fixes\Helpers\Order\DiscountCalculation;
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
    $currency_formatter = \Drupal::service('commerce_price.currency_formatter');

    if (isset($data['product_id'], $data['quantity'])) {
      $product_id = $data['product_id'];
      $quantity = $data['quantity'];

      $cart = $this->cartProvider->getCart('default');
      if ($cart) {
        $order_items = $cart->get('order_items')->referencedEntities();
        $order_item = NULL;
        foreach ($order_items as $item) {
          if ($item->id() === $product_id) {
            $order_item = $item;
            $order_item->setQuantity($quantity);
            $order_item->save();
            $formatted_total_item_price = $currency_formatter->format($order_item->getTotalPrice()->getNumber(), $order_item->getTotalPrice()->getCurrencyCode());
            break;
          }
        }

        if ($order_item) {
          $this->cartManager->updateOrderItem($cart, $order_item);
          $cart->save();
        }

        if ($cart->getTotalPrice() !== NULL) {
          $total_price = $cart->getTotalPrice();
          $currency_code = $total_price->getCurrencyCode();
          $formatted_price = $currency_formatter->format($total_price->getNumber(), $currency_code);

          $adjustment_sum = NULL;
          $adjustments = $cart->collectAdjustments();
          foreach ($adjustments as $adjustment) {
            $adjustment_sum += $adjustment->getAmount()->getNumber();
          }
          $adjustment_formatted = $currency_formatter->format($adjustment_sum, $total_price->getCurrencyCode());

          $quantity_sum = NULL;
          $discount_amount = 0;
          foreach ($order_items as $item_adjust) {
            $quantity_item = $item_adjust->getQuantity();
            $quantity_sum = $quantity_item + $quantity_sum;

            $discount_amount += DiscountCalculation::calculate($item_adjust, $quantity_item);
          }
          if (isset($discount_amount, $currency_code)) {
            $discount_amount = $currency_formatter->format($discount_amount, $currency_code);
          }
        }

        $response = new JsonResponse([
          'status' => 'success',
          'quantity_item' => $quantity_sum,
          'quantity_update_item' => $quantity,
          'total_price' => $formatted_price,
          'adjustment' => $adjustment_formatted,
          'discount' => $discount_amount,
          'total_item_price' => $formatted_total_item_price,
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
