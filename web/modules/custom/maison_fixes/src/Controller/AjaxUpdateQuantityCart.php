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
          if ($item->id() === $product_id) {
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

            $purchased_entity = $item_adjust->getPurchasedEntity();
            if (isset($purchased_entity->get('onsale')->getValue()["0"]["value"])) {
              if ($item_adjust->getUnitPrice()) {
                $unit_price = $item_adjust->getUnitPrice();
                if (isset($unit_price)) {
                  $unit_price_number = $unit_price->getNumber();
                  $unit_price_currency = $unit_price->getCurrencyCode();
                }
              }
              if (isset($purchased_entity->get('field_final_price')->getValue()[0]["number"], $unit_price_number)) {
                $discount_amount += ($purchased_entity->get('field_final_price')->getValue()[0]["number"] - $unit_price_number)*$quantity_item;
              }
            }
          }
          if (isset($discount_amount, $unit_price_currency)) {
            $discount_amount = $currency_formatter->format($discount_amount, $unit_price_currency);
          }
        }

        $response = new JsonResponse([
          'status' => 'success',
          'quantity_item' => $quantity_sum,
          'quantity_update_item' => $quantity,
          'total_price' => $formatted_price,
          'adjustment' => $adjustment_formatted,
          'discount' => $discount_amount,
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
