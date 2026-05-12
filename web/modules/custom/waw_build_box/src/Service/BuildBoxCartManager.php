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
    $box = $variations[$selectedBoxId];
    $orderItem = $this->cartManager->createOrderItem($box, 1);
    // Apply field_final_price as the actual unit_price so Commerce's own
    // subtotal / total calculation uses the promo/sale price, not the
    // catalogue price. Without this the order totals diverge from the
    // prices shown in the Build Box wizard and the cart display.
    $this->applyFinalPrice($orderItem, $box);
    $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
    $this->mapBuildMetadata($orderItem, $payload, $group_id);
    $orderItem->save();

    // ✅ Add ITEMS
    foreach ($itemIds as $id) {
      $variation = $variations[$id];
      $orderItem = $this->cartManager->createOrderItem($variation, 1);
      $this->applyFinalPrice($orderItem, $variation);
      $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
      $this->mapBuildMetadata($orderItem, $payload, $group_id);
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

  /**
   * Sets the order item's unit_price to field_final_price when available.
   *
   * Commerce calculates the order subtotal and total from unit_price, not
   * from the display-only field_final_price field. If we leave unit_price
   * at the catalogue value the cart totals will not match the prices shown
   * in the Build Box wizard and the checkout summary.
   *
   * IMPORTANT: setUnitPrice() is called with override=FALSE (the default).
   * FinalPriceResolver (priority 100) already tells OrderRefresh to use
   * field_final_price on every recalculation. Passing TRUE here would lock
   * the price and prevent Commerce Tax from performing its tax-inclusive
   * adjustment, causing VAT to be added on top of an already tax-inclusive
   * price (double-taxation). With override=FALSE, OrderRefresh replaces this
   * initial value with the correctly tax-adjusted price on the next refresh.
   */
  protected function applyFinalPrice($orderItem, $variation): void {
    if (
      !$variation->hasField('field_final_price') ||
      $variation->get('field_final_price')->isEmpty()
    ) {
      return;
    }

    $price_item = $variation->get('field_final_price')->first();
    if (!$price_item) {
      return;
    }

    try {
      $final_price = new \Drupal\commerce_price\Price(
        $price_item->get('number')->getValue(),
        $price_item->get('currency_code')->getValue()
      );
      // Override=FALSE: let Commerce Tax adjust this price correctly during
      // OrderRefresh. FinalPriceResolver ensures the right base price is
      // always used, so locking is not needed and causes double-taxation.
      $orderItem->setUnitPrice($final_price, FALSE);
    }
    catch (\Exception $e) {
      // Leave the default unit_price intact if the field value is malformed.
    }
  }

  protected function mapBuildMetadata($orderItem, array $payload, $group_id): void {

    if ($orderItem->hasField('field_build_box_group')) {
      $orderItem->set('field_build_box_group', $group_id);
    }

    // The order item entity type does not have dedicated fields for gift
    // metadata (field_gift_message, field_recipient, etc. do not exist in
    // the schema).  We store all build-wizard metadata in the order item's
    // built-in 'data' blob, which is a serialized key-value store designed
    // for exactly this purpose.  Values written here survive order saves and
    // can be read back with $orderItem->getData('waw_*').
    $orderItem->setData('waw_gift_message',       $payload['giftMessage']  ?? '');
    $orderItem->setData('waw_recipient',           $payload['recipient']   ?? '');
    $orderItem->setData('waw_sender',              $payload['sender']      ?? '');
    $orderItem->setData('waw_delivery_date',       $payload['deliveryDate'] ?? '');
    $orderItem->setData('waw_delivery_time_slot',  $payload['timeSlot']    ?? '');
  }

}