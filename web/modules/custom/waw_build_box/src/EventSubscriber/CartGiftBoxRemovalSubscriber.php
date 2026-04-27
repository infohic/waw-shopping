<?php

namespace Drupal\waw_build_box\EventSubscriber;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\Event\CartEvents;
use Drupal\commerce_cart\Event\CartOrderItemRemoveEvent;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * When a gift-box order item is removed, also removes every gift item that
 * belongs to the same group on the same order.
 *
 * Strategy (two-tier, most-specific first):
 *
 * 1. field_build_box_group match — if the removed item has the group field
 *    AND other items on the order share the same value, remove them all.
 *    This is the precise path when the field exists on all order item bundles.
 *
 * 2. Gift-item sweep — if the removed item is a gift_box variation and tier 1
 *    found nothing, remove every order item whose purchased entity has
 *    field_enable_as_gift = TRUE on the same order.
 *    This handles sites where field_build_box_group only exists on the box
 *    bundle (not on regular product order item bundles).
 */
class CartGiftBoxRemovalSubscriber implements EventSubscriberInterface {

  /** @var array<string, true> Re-entrancy guard keyed by group id or order id. */
  private static array $processing = [];

  public function __construct(
    protected CartManagerInterface $cartManager,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public static function getSubscribedEvents(): array {
    return [
      CartEvents::CART_ORDER_ITEM_REMOVE => ['onItemRemoved', 0],
    ];
  }

  public function onItemRemoved(CartOrderItemRemoveEvent $event): void {
    $removed_item = $event->getOrderItem();
    $removed_id   = (string) $removed_item->id();

    // ── Tier 1: group-field match ─────────────────────────────────────────
    if ($removed_item->hasField('field_build_box_group') &&
        !$removed_item->get('field_build_box_group')->isEmpty()) {

      $group_id = (string) $removed_item->get('field_build_box_group')->value;

      if (isset(self::$processing[$group_id])) {
        return;
      }
      self::$processing[$group_id] = TRUE;

      try {
        $cart = $event->getCart();

        // DB query — covers items on any bundle that has the field.
        $sibling_ids = $this->entityTypeManager
          ->getStorage('commerce_order_item')
          ->getQuery()
          ->accessCheck(FALSE)
          ->condition('order_id', $cart->id())
          ->condition('field_build_box_group', $group_id)
          ->execute();

        $siblings = $sibling_ids
          ? $this->entityTypeManager->getStorage('commerce_order_item')->loadMultiple($sibling_ids)
          : [];

        // In-memory fallback (field not yet flushed to DB).
        if (empty($siblings)) {
          foreach ($cart->getItems() as $cart_item) {
            if (!$cart_item->hasField('field_build_box_group') ||
                $cart_item->get('field_build_box_group')->isEmpty()) {
              continue;
            }
            if ((string) $cart_item->get('field_build_box_group')->value === $group_id) {
              $siblings[(string) $cart_item->id()] = $cart_item;
            }
          }
        }

        foreach ($siblings as $sibling) {
          if ((string) $sibling->id() === $removed_id) {
            continue;
          }
          $this->cartManager->removeOrderItem($cart, $sibling);
        }

        // If we found and removed siblings, we're done.
        if (!empty($siblings)) {
          return;
        }
      }
      finally {
        unset(self::$processing[$group_id]);
      }
    }

    // ── Tier 2: gift-box sweep ────────────────────────────────────────────
    // Runs when: (a) the removed item is a gift_box variation, AND
    //            (b) tier 1 found no siblings (field missing on item bundles).
    if (!$this->isGiftBox($removed_item)) {
      return;
    }

    $order_key = 'order_' . $event->getCart()->id();
    if (isset(self::$processing[$order_key])) {
      return;
    }
    self::$processing[$order_key] = TRUE;

    try {
      $cart = $event->getCart();

      foreach ($cart->getItems() as $cart_item) {
        if ((string) $cart_item->id() === $removed_id) {
          continue;
        }

        $purchased = $cart_item->getPurchasedEntity();
        if (!$purchased) {
          continue;
        }

        // Remove any item whose variation is marked as a gift item.
        if ($purchased->hasField('field_enable_as_gift') &&
            !$purchased->get('field_enable_as_gift')->isEmpty() &&
            (bool) $purchased->get('field_enable_as_gift')->value) {
          $this->cartManager->removeOrderItem($cart, $cart_item);
        }
      }
    }
    finally {
      unset(self::$processing[$order_key]);
    }
  }

  protected function isGiftBox(OrderItemInterface $order_item): bool {
    $purchased = $order_item->getPurchasedEntity();
    return $purchased && $purchased->bundle() === 'gift_box';
  }

}
