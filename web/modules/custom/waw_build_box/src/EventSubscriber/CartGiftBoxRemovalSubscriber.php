<?php

namespace Drupal\waw_build_box\EventSubscriber;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\Event\CartEntityAddEvent;
use Drupal\commerce_cart\Event\CartEvents;
use Drupal\commerce_cart\Event\CartOrderItemRemoveEvent;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Removes all gift-box group items when the box itself is removed from the cart.
 *
 * Every item added via the Build-a-Box wizard shares the same
 * field_build_box_group value.  The box product variation has bundle
 * 'gift_box'.  When the box row is deleted we iterate the order and
 * remove every sibling that carries the same group ID.
 */
class CartGiftBoxRemovalSubscriber implements EventSubscriberInterface {

  public function __construct(
    protected CartManagerInterface $cartManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      CartEvents::CART_ORDER_ITEM_REMOVE => ['onItemRemoved', 0],
    ];
  }

  /**
   * React to an order-item removal.
   *
   * If the removed item is a gift box, find every other order item that
   * belongs to the same build-box group and remove them from the cart too.
   */
  public function onItemRemoved(CartOrderItemRemoveEvent $event): void {
    $removed_item = $event->getOrderItem();

    // Only act when a gift-box variation is the one being removed.
    if (!$this->isGiftBox($removed_item)) {
      return;
    }

    // Guard: the item must carry a group ID.
    if (!$removed_item->hasField('field_build_box_group') ||
        $removed_item->get('field_build_box_group')->isEmpty()) {
      return;
    }

    $group_id = $removed_item->get('field_build_box_group')->value;
    $cart     = $event->getCart();

    // Collect siblings that belong to the same group.
    $to_remove = [];
    foreach ($cart->getItems() as $item) {
      // Skip the box itself (already being removed by Commerce).
      if ($item->id() === $removed_item->id()) {
        continue;
      }
      if (!$item->hasField('field_build_box_group') ||
          $item->get('field_build_box_group')->isEmpty()) {
        continue;
      }
      if ($item->get('field_build_box_group')->value === $group_id) {
        $to_remove[] = $item;
      }
    }

    // Remove siblings.  We use removeOrderItem() so Commerce fires the
    // correct events, recalculates order totals, etc.
    foreach ($to_remove as $item) {
      $this->cartManager->removeOrderItem($cart, $item);
    }
  }

  /**
   * Returns TRUE if the order item's purchased entity is a gift_box variation.
   */
  protected function isGiftBox(OrderItemInterface $order_item): bool {
    $purchased = $order_item->getPurchasedEntity();
    if (!$purchased) {
      return FALSE;
    }
    return $purchased->bundle() === 'gift_box';
  }

}
