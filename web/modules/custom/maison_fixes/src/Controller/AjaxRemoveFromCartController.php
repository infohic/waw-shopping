<?php

namespace Drupal\maison_fixes\Controller;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Drupal\commerce_store\Entity\Store;
use Drupal\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\maison_fixes\Helpers\Order\DiscountCalculation;
use Drupal\views\Views;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Handles AJAX requests for removing items from the cart.
 */
class AjaxRemoveFromCartController {

  protected $cartManager;
  protected $cartProvider;

  public function __construct(CartManagerInterface $cart_manager, CartProviderInterface $cart_provider) {
    $this->cartManager = $cart_manager;
    $this->cartProvider = $cart_provider;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('commerce_cart.cart_manager'),
      $container->get('commerce_cart.cart_provider')
    );
  }

  public function remove(Request $request) {
    $order_item_id = $request->request->get('order_item_id');

    if ($order_item_id) {
      $cart = $this->cartProvider->getCart('default');
      if ($cart) {
        $order_items = $cart->get('order_items')->referencedEntities();
        $order_item = NULL;
        foreach ($order_items as $item) {
          if ($item->id() === $order_item_id) {
            $order_item = $item;
            break;
          }
        }

        if ($order_item) {
          $this->cartManager->removeOrderItem($cart, $order_item);
          $cart->save();
          if ($cart->getTotalPrice() !== NULL) {
            $total_price = $cart->getTotalPrice();
            $currency_formatter = \Drupal::service('commerce_price.currency_formatter');
            $formatted_price = $currency_formatter->format($total_price->getNumber(), $total_price->getCurrencyCode());
            $order_items = $cart->get('order_items')->referencedEntities();
            $adjustment_sum = NULL;
            $adjustments = $cart->collectAdjustments();
            foreach ($adjustments as $adjustment) {
              $adjustment_sum += $adjustment->getAmount()->getNumber();
            }

            $quantity_sum = NULL;
            $discount_amount = NULL;
            foreach ($order_items as $item_adjust) {
              $quantity = $item_adjust->getQuantity();
              $quantity_sum = $quantity + $quantity_sum;

              if ($order_item_id !== $item_adjust->get('order_item_id')->getValue()["0"]["value"]) {
                $discount_amount += DiscountCalculation::calculate($item_adjust, $quantity);
              }
            }
            if (isset($discount_amount) && $discount_amount !== 0) {
              $discount_amount = $currency_formatter->format($discount_amount, $total_price->getCurrencyCode());
            }
            $adjustment_formatted = $currency_formatter->format($adjustment_sum, $total_price->getCurrencyCode());
          } else {
            $discount_amount = null;
            $formatted_price = NULL;
            $adjustment_formatted = NULL;
          }
          $quantity_removed_item = $order_item->getQuantity();
          $quantity_new = $quantity_sum - $quantity_removed_item;

          $response = new JsonResponse([
            'status' => 'success',
            'quantity_item' => $quantity_new,
            'total_price' => $formatted_price,
            'adjustment' => $adjustment_formatted,
            'discount' => $discount_amount ?? null,
          ]);

          $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
          $response->headers->set('Pragma', 'no-cache');
          $response->headers->set('Expires', '0');

          return $response;
        }
      }
    }

    return new JsonResponse(['status' => 'error', 'message' => 'Unable to remove item']);
  }
}
