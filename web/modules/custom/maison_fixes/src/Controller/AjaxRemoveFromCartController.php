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

          return new JsonResponse([
            'status' => 'success',
            'message' => 'Item removed from cart',
          ]);
        }
      }
    }

    return new JsonResponse(['status' => 'error', 'message' => 'Unable to remove item']);
  }
}
