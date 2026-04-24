<?php

namespace Drupal\waw_build_box\EventSubscriber;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\Event\CartEvents;
use Drupal\commerce_cart\Event\CartOrderItemRemoveEvent;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Removes ALL gift-box group siblings when any item in the group is removed.
 *
 * Every Build-a-Box order item (box + gift products) shares the same
 * field_build_box_group value written by BuildBoxCartManager.
 *
 * NOTE: BuildBoxCartManager uses combine=FALSE so every gift item is its own
 * distinct order-item row with field_build_box_group persisted to the DB.
 * This subscriber queries that field directly, so it is immune to any
 * in-memory staleness of the order object.
 *
 * A static re-entrancy guard prevents the infinite loop that would otherwise
 * occur because removeOrderItem() dispatches CART_ORDER_ITEM_REMOVE again
 * for each sibling we delete here.
 */
class CartGiftBoxRemovalSubscriber implements EventSubscriberInterface {

  /**
   * Group IDs currently being processed — prevents recursive re-entry.
   *
   * @var array<string, true>
   */
  private static array $processing = [];

  public function __construct(
    protected CartManagerInterface $cartManager,
    protected EntityTypeManagerInterface $entityTypeManager,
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
   * Remove every sibling order item that shares the same build-box group.
   */
  public function onItemRemoved(CartOrderItemRemoveEvent $event): void {
    $removed_item = $event->getOrderItem();

    // Only act on items that belong to a build-box group.
    if (!$removed_item->hasField('field_build_box_group') ||
        $removed_item->get('field_build_box_group')->isEmpty()) {
      return;
    }

    $group_id   = (string) $removed_item->get('field_build_box_group')->value;
    $removed_id = (string) $removed_item->id();

    // Re-entrancy guard: removeOrderItem() below fires this event again for
    // each sibling — bail immediately to avoid an infinite loop.
    if (isset(self::$processing[$group_id])) {
      return;
    }
    self::$processing[$group_id] = TRUE;

    try {
      $cart = $event->getCart();

      // Query order_item storage directly by group ID + order ID.
      // This is reliable because BuildBoxCartManager saves the field to the DB
      // (combine=FALSE + explicit $orderItem->save() after addOrderItem).
      $sibling_ids = $this->entityTypeManager
        ->getStorage('commerce_order_item')
        ->getQuery()
        ->accessCheck(FALSE)
        ->condition('order_id', $cart->id())
        ->condition('field_build_box_group', $group_id)
        ->execute();

      if (empty($sibling_ids)) {
        return;
      }

      /** @var \Drupal\commerce_order\Entity\OrderItemInterface[] $siblings */
      $siblings = $this->entityTypeManager
        ->getStorage('commerce_order_item')
        ->loadMultiple($sibling_ids);

      foreach ($siblings as $sibling) {
        // Skip the item Commerce is already removing.
        if ((string) $sibling->id() === $removed_id) {
          continue;
        }
        $this->cartManager->removeOrderItem($cart, $sibling);
      }
    }
    finally {
      unset(self::$processing[$group_id]);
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
