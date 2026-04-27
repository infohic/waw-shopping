<?php

namespace Drupal\waw_build_box\EventSubscriber;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\Event\CartEvents;
use Drupal\commerce_cart\Event\CartOrderItemRemoveEvent;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Removes ALL gift-group items when any one of them is removed.
 */
class CartGiftBoxRemovalSubscriber implements EventSubscriberInterface {

  private static array $processing = [];

  public function __construct(
    protected CartManagerInterface $cartManager,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected Connection $database,
  ) {}

  public static function getSubscribedEvents(): array {
    return [
      CartEvents::CART_ORDER_ITEM_REMOVE => ['onItemRemoved', 0],
    ];
  }

  public function onItemRemoved(CartOrderItemRemoveEvent $event): void {
    $removed_item = $event->getOrderItem();
    $removed_id   = (string) $removed_item->id();
    $cart         = $event->getCart();
    $order_id     = (string) $cart->id();

    if (!$this->isGiftRelated($removed_item)) {
      return;
    }

    $guard = 'order_' . $order_id;
    if (isset(self::$processing[$guard])) {
      return;
    }
    self::$processing[$guard] = TRUE;

    try {
      // ── Tier 1: field_build_box_group match ──────────────────────────────
      $group_id = NULL;
      if ($removed_item->hasField('field_build_box_group') &&
          !$removed_item->get('field_build_box_group')->isEmpty()) {
        $group_id = (string) $removed_item->get('field_build_box_group')->value;
      }

      if ($group_id) {
        $ids = $this->entityTypeManager
          ->getStorage('commerce_order_item')
          ->getQuery()
          ->accessCheck(FALSE)
          ->condition('order_id', $order_id)
          ->condition('field_build_box_group', $group_id)
          ->execute();

        if (!empty($ids)) {
          foreach ($this->entityTypeManager->getStorage('commerce_order_item')->loadMultiple($ids) as $item) {
            if ((string) $item->id() !== $removed_id) {
              $this->cartManager->removeOrderItem($cart, $item);
            }
          }
          return;
        }
      }

      // ── Tier 2: direct DB query — find gift items by purchased entity ─────
      // We query commerce_order_item for this order, then JOIN to the product
      // variation table to find rows where the variation bundle is 'gift_box'
      // OR where field_enable_as_gift = 1. No entity loading needed — avoids
      // stale entity cache issues with getPurchasedEntity().
      $gift_item_ids = $this->findGiftItemIdsByDb($order_id, $removed_id);

      foreach ($gift_item_ids as $item_id) {
        $item = $this->entityTypeManager
          ->getStorage('commerce_order_item')
          ->load($item_id);
        if ($item) {
          $this->cartManager->removeOrderItem($cart, $item);
        }
      }
    }
    finally {
      unset(self::$processing[$guard]);
    }
  }

  /**
   * Queries the DB directly to find order item IDs on this order whose
   * purchased variation is either bundle=gift_box OR field_enable_as_gift=1.
   *
   * Uses raw SQL to avoid entity cache issues that cause getPurchasedEntity()
   * to return stale or incomplete variation data.
   */
  protected function findGiftItemIdsByDb(string $order_id, string $exclude_id): array {
    // commerce_order_item base table.
    // purchased_entity_type = 'commerce_product_variation'
    // purchased_entity      = variation ID

    // Step 1: get all remaining order item IDs + their variation IDs for this order.
    $rows = $this->database->select('commerce_order_item', 'oi')
      ->fields('oi', ['order_item_id', 'purchased_entity'])
      ->condition('oi.order_id', $order_id)
      ->condition('oi.purchased_entity_type', 'commerce_product_variation')
      ->condition('oi.order_item_id', $exclude_id, '!=')
      ->execute()
      ->fetchAll();

    if (empty($rows)) {
      return [];
    }

    $variation_to_item = [];
    foreach ($rows as $row) {
      $variation_to_item[(string) $row->purchased_entity][] = (string) $row->order_item_id;
    }

    $variation_ids = array_keys($variation_to_item);

    // Step 2: find which variation IDs are gift_box bundle.
    // commerce_product_variation base table has 'type' column = bundle.
    $gift_variation_ids = [];

    $box_ids = $this->database->select('commerce_product_variation', 'v')
      ->fields('v', ['variation_id'])
      ->condition('v.variation_id', $variation_ids, 'IN')
      ->condition('v.type', 'gift_box')
      ->execute()
      ->fetchCol();

    foreach ($box_ids as $vid) {
      $gift_variation_ids[(string) $vid] = TRUE;
    }

    // Step 3: find which variation IDs have field_enable_as_gift = 1.
    // Field data table: commerce_product_variation__field_enable_as_gift
    $gift_field_ids = [];
    try {
      $gift_field_ids = $this->database
        ->select('commerce_product_variation__field_enable_as_gift', 'f')
        ->fields('f', ['entity_id'])
        ->condition('f.entity_id', $variation_ids, 'IN')
        ->condition('f.field_enable_as_gift_value', 1)
        ->execute()
        ->fetchCol();
    }
    catch (\Exception $e) {
      // Table may not exist if field hasn't been created yet.
    }

    foreach ($gift_field_ids as $vid) {
      $gift_variation_ids[(string) $vid] = TRUE;
    }

    // Step 4: collect order item IDs whose variation matched.
    $result = [];
    foreach ($gift_variation_ids as $vid => $_) {
      if (!empty($variation_to_item[$vid])) {
        foreach ($variation_to_item[$vid] as $item_id) {
          $result[] = $item_id;
        }
      }
    }

    return $result;
  }

  protected function isGiftRelated(OrderItemInterface $order_item): bool {
    $purchased = $order_item->getPurchasedEntity();
    if (!$purchased) {
      // Fallback: check via DB if entity can't be loaded.
      return $this->isGiftRelatedByDb($order_item);
    }
    if ($purchased->bundle() === 'gift_box') {
      return TRUE;
    }
    return $purchased->hasField('field_enable_as_gift')
      && !$purchased->get('field_enable_as_gift')->isEmpty()
      && (bool) $purchased->get('field_enable_as_gift')->value;
  }

  protected function isGiftRelatedByDb(OrderItemInterface $order_item): bool {
    $vid = $order_item->get('purchased_entity')->target_id;
    if (!$vid) {
      return FALSE;
    }

    $is_box = (bool) $this->database->select('commerce_product_variation', 'v')
      ->fields('v', ['variation_id'])
      ->condition('v.variation_id', $vid)
      ->condition('v.type', 'gift_box')
      ->countQuery()
      ->execute()
      ->fetchField();

    if ($is_box) {
      return TRUE;
    }

    try {
      return (bool) $this->database
        ->select('commerce_product_variation__field_enable_as_gift', 'f')
        ->fields('f', ['entity_id'])
        ->condition('f.entity_id', $vid)
        ->condition('f.field_enable_as_gift_value', 1)
        ->countQuery()
        ->execute()
        ->fetchField();
    }
    catch (\Exception $e) {
      return FALSE;
    }
  }

}
