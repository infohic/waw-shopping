<?php

namespace Drupal\waw_build_box\EventSubscriber;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\Event\CartEvents;
use Drupal\commerce_cart\Event\CartOrderItemRemoveEvent;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Removes grouped gift items when a gift box is removed.
 */
class CartGiftBoxRemovalSubscriber implements EventSubscriberInterface {

  /**
   * Re-entrancy guard.
   *
   * @var array<string, true>
   */
  private static array $processing = [];

  public function __construct(
    protected CartManagerInterface $cartManager,
    protected EntityTypeManagerInterface $entityTypeManager
  ) {}

  public static function getSubscribedEvents(): array {
    return [
      CartEvents::CART_ORDER_ITEM_REMOVE => ['onItemRemoved', 0],
    ];
  }

  public function onItemRemoved(CartOrderItemRemoveEvent $event): void {
    $removed_item = $event->getOrderItem();
    $removed_id = (string) $removed_item->id();

    // ---------------- Tier 1: remove siblings in same build-box group.
    if (
      $removed_item->hasField('field_build_box_group') &&
      !$removed_item->get('field_build_box_group')->isEmpty()
    ) {

      $group_id = (string) $removed_item->get('field_build_box_group')->value;

      if (isset(self::$processing[$group_id])) {
        return;
      }

      // Set the guard BEFORE collecting siblings and keep it active for the
      // entire removal loop. Previously this was inside a try/finally that
      // unset the guard as soon as the first sub-event's finally block ran —
      // i.e. after removing sibling B the guard was gone, so the re-entrant
      // call triggered by removing sibling C would find no guard, re-query
      // the group (including now-deleted entities) and throw an exception
      // surfaced to the user as "An error occurred while processing your
      // request." Moving the unset() to after the full loop prevents this.
      self::$processing[$group_id] = TRUE;

      try {
        $cart = $event->getCart();

        $sibling_ids = $this->entityTypeManager
          ->getStorage('commerce_order_item')
          ->getQuery()
          ->accessCheck(FALSE)
          ->condition('order_id', $cart->id())
          ->condition('field_build_box_group', $group_id)
          ->execute();

        $siblings = $sibling_ids
          ? $this->entityTypeManager
              ->getStorage('commerce_order_item')
              ->loadMultiple($sibling_ids)
          : [];

        // Fallback in case DB query misses unsaved items.
        if (empty($siblings)) {
          foreach ($cart->getItems() as $cart_item) {
            if (
              !$cart_item->hasField('field_build_box_group') ||
              $cart_item->get('field_build_box_group')->isEmpty()
            ) {
              continue;
            }

            if ((string) $cart_item->get('field_build_box_group')->value === $group_id) {
              $siblings[(string) $cart_item->id()] = $cart_item;
            }
          }
        }

        $removed_siblings = FALSE;

        foreach ($siblings as $sibling) {
          if ((string) $sibling->id() === $removed_id) {
            continue;
          }

          $this->cartManager->removeOrderItem($cart, $sibling);
          $removed_siblings = TRUE;
        }

        $cart->save();
      }
      finally {
        // Guard released here — after the full loop completes (or on
        // exception). Every re-entrant event fired during the loop sees the
        // guard and exits early, preventing crashes on entities that were
        // already deleted by an earlier loop iteration.
        unset(self::$processing[$group_id]);
      }

      if ($removed_siblings) {
        return;
      }
    }

    // ---------------- Tier 2 fallback: remove all gift items.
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

        if (
          $purchased->hasField('field_enable_as_gift') &&
          !$purchased->get('field_enable_as_gift')->isEmpty() &&
          (bool) $purchased->get('field_enable_as_gift')->value
        ) {
          $this->cartManager->removeOrderItem($cart, $cart_item);
        }
      }

      $cart->save();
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