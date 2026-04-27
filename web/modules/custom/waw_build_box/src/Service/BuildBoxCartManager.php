<?php

namespace Drupal\waw_build_box\Service;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;

class BuildBoxCartManager {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected CartManagerInterface $cartManager,
    protected CartProviderInterface $cartProvider,
    protected AccountProxyInterface $currentUser,
    protected ConfigFactoryInterface $configFactory,
  ) {}

  protected function generateGroupId(): string {
    return 'waw_box_' . time() . '_' . rand(1000, 9999);
  }

  public function addBuildToCart(array $payload): array {
    $config = $this->configFactory->get('waw_build_box.settings');
    $storeId = $config->get('store_id');
    $orderType = $config->get('order_type') ?: 'default';

    if (!$storeId) {
      return ['status' => 'error', 'message' => 'Store is not configured.'];
    }

    $store = $this->entityTypeManager->getStorage('commerce_store')->load($storeId);
    if (!$store) {
      return ['status' => 'error', 'message' => 'Store could not be loaded.'];
    }

    $selectedBoxId = $payload['selectedBox']['id'] ?? NULL;
    $itemIds = array_map(fn ($item) => $item['id'] ?? NULL, $payload['cart'] ?? []);
    $itemIds = array_values(array_filter($itemIds));

    if (!$selectedBoxId || empty($itemIds)) {
      return ['status' => 'error', 'message' => 'Select box and items.'];
    }

    $variationIds = array_unique(array_merge([$selectedBoxId], $itemIds));
    $variations = $this->entityTypeManager
      ->getStorage('commerce_product_variation')
      ->loadMultiple($variationIds);

    foreach ($variationIds as $id) {
      if (empty($variations[$id])) {
        return ['status' => 'error', 'message' => 'Invalid product selected.'];
      }
    }

    $cart = $this->cartProvider->getCart($orderType, $store, $this->currentUser)
      ?: $this->cartProvider->createCart($orderType, $store, $this->currentUser);

    // ✅ Generate group ID
    $group_id = $this->generateGroupId();

    // ✅ Add BOX
    // combine=FALSE is critical: Commerce's combine=TRUE may merge this item
    // with an existing cart row for the same variation, creating a new entity
    // that silently drops field_build_box_group. With combine=FALSE every
    // Build-a-Box order item is always its own distinct row.
    // NOTE: mapBuildMetadata() is called BEFORE addOrderItem() so that
    // field_build_box_group is set on the entity before Commerce's internal
    // save fires inside addOrderItem(). If we set it after, the first DB write
    // persists a blank group ID and the subscriber cannot find siblings.
    $box = $variations[$selectedBoxId];
    $orderItem = $this->cartManager->createOrderItem($box, 1);
    $this->mapBuildMetadata($orderItem, $payload, $group_id);
    $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
    $orderItem->save();

    // ✅ Add ITEMS
    foreach ($itemIds as $id) {
      $variation = $variations[$id];
      $orderItem = $this->cartManager->createOrderItem($variation, 1);
      $this->mapBuildMetadata($orderItem, $payload, $group_id);
      $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
      $orderItem->save();
    }

    $cart->save();

    return [
      'status' => 'ok',
      'message' => 'Box added to cart',
      'cart_id' => $cart->id(),
      'cart_url' => Url::fromRoute('commerce_cart.page')->toString(),
      'checkout_url' => Url::fromRoute('commerce_checkout.form', ['commerce_order' => $cart->id(), 'step' => 'order_information'])->toString(),
    ];
  }

  protected function mapBuildMetadata($orderItem, array $payload, $group_id): void {

    if ($orderItem->hasField('field_build_box_group')) {
      $orderItem->set('field_build_box_group', $group_id);
    }

    if ($orderItem->hasField('field_gift_message')) {
      $orderItem->set('field_gift_message', $payload['giftMessage'] ?? '');
    }
  }

}