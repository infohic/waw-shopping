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

        $storage = $this->entityTypeManager->getStorage('commerce_order_item');

        $sibling_ids = $storage
          ->getQuery()
          ->accessCheck(FALSE)
          ->condition('order_id', $cart->id())
          ->condition('field_build_box_group', $group_id)
          ->execute();

        // FIX: load without access checks by querying individually via storage,
        // so a permission gap on one item never silently skips the whole group.
        // loadMultiple() respects entity access and can drop items the current
        // user cannot view (e.g. during an anonymous/session cart edge case),
        // leaving orphan rows in the cart and causing a stale-token AJAX error
        // on the next remove attempt ("Unable to remove item").
        $siblings = [];
        if ($sibling_ids) {
          foreach ($sibling_ids as $id) {
            $item = $storage->loadUnchanged($id);
            if ($item instanceof OrderItemInterface) {
              $siblings[(string) $id] = $item;
            }
          }
        }

        // Fallback in case DB query misses unsaved (new, not-yet-persisted) items.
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

        foreach ($siblings as $sibling) {
          if ((string) $sibling->id() === $removed_id) {
            continue;
          }

          $this->cartManager->removeOrderItem($cart, $sibling);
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

      // Tier 1 handled the group (field_build_box_group was set) — skip Tier 2
      // regardless of whether any siblings were found. Falling through to Tier 2
      // here would attempt a second cascade removal on the same cart save, which
      // can trigger a "token mismatch / unable to remove item" AJAX error when
      // Commerce's form token has already been refreshed by the Tier 1 save above.
      return;
    }

    // ---------------- Tier 2 fallback: remove all gift items when a gift_box
    // variation is removed but was NOT tagged with field_build_box_group
    // (e.g. items added before the group-ID feature was deployed).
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