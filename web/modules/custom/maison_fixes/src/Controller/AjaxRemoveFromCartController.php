<?php

namespace Drupal\maison_fixes\Controller;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Drupal\commerce_store\Entity\Store;
use Drupal\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\HtmlCommand;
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
          if ($item->id() == $order_item_id) {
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
            $adjustment = $order_item->getAdjustments();
            $adjustment_amount = $adjustment[0]->getAmount();
            $adjustment_num = $adjustment_amount->getNumber();
            $adjustment_currency = $adjustment_amount->getCurrencyCode();
            $adjustment_sum = NULL;
            $quantity_sum = NULL;
            $discount_amount = 0;
            foreach ($order_items as $item_adjust) {
              $quantity = $item_adjust->getQuantity();
              $quantity_sum = $quantity + $quantity_sum;
              $adjustment_item = $item_adjust->getAdjustments();
              $adjustment_item_amount = $adjustment_item[0]->getAmount();
              $adjustment_item_num = $adjustment_item_amount->getNumber();
              $adjustment_sum = $adjustment_item_num + $adjustment_sum;

              $purchased_entity = $item_adjust->getPurchasedEntity();
              if ($order_item_id !== $item_adjust->get('order_item_id')->getValue()["0"]["value"]) {
                if (isset($purchased_entity->get('onsale')->getValue()["0"]["value"])) {
                  if ($item_adjust->getUnitPrice()) {
                    $unit_price = $item_adjust->getUnitPrice();
                    if (isset($unit_price)) {
                      $unit_price_number = $unit_price->getNumber();
                      $unit_price_currency = $unit_price->getCurrencyCode();
                    }
                  }
                  if (isset($purchased_entity->get('field_final_price')->getValue()[0]["number"], $unit_price_number)) {
                    $discount_amount += $purchased_entity->get('field_final_price')->getValue()[0]["number"] - $unit_price_number;
                  }
                }
              }
            }
            if (isset($discount_amount, $unit_price_currency)) {
              $discount_amount = $currency_formatter->format($discount_amount, $unit_price_currency);
            }
            $adjustment_difference = $adjustment_sum - $adjustment_num;
            $adjustment_formatted = $currency_formatter->format($adjustment_difference, $adjustment_currency);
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
