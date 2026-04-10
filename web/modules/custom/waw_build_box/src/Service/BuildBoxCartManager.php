<?php

namespace Drupal\waw_build_box\Service;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;

class BuildBoxCartManager {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected CartManagerInterface $cartManager,
    protected CartProviderInterface $cartProvider,
    protected AccountProxyInterface $currentUser,
    protected ConfigFactoryInterface $configFactory,
  ) {}

  public function addBuildToCart(array $payload): array {
    $config = $this->configFactory->get('waw_build_box.settings');
    $storeId = $config->get('store_id');
    $orderType = $config->get('order_type') ?: 'default';

    if (!$storeId) {
      return ['status' => 'error', 'message' => 'Store is not configured.'];
    }

    $store = $this->entityTypeManager->getStorage('commerce_store')->load($storeId);
    if (!$store) {
      return ['status' => 'error', 'message' => 'Configured store could not be loaded.'];
    }

    $selectedBoxId = $payload['selectedBox']['id'] ?? NULL;
    $itemIds = array_map(static fn ($item) => $item['id'] ?? NULL, $payload['cart'] ?? []);
    $itemIds = array_values(array_filter($itemIds));

    if (!$selectedBoxId || empty($itemIds)) {
      return ['status' => 'error', 'message' => 'Please select a box and at least one item.'];
    }

    $uniqueVariationIds = array_values(array_unique(array_merge([$selectedBoxId], $itemIds)));
    $variations = $this->entityTypeManager->getStorage('commerce_product_variation')->loadMultiple($uniqueVariationIds);

    foreach ($uniqueVariationIds as $variationId) {
      if (empty($variations[$variationId])) {
        return ['status' => 'error', 'message' => 'One or more selected products are unavailable.'];
      }
    }

    foreach ($variations as $variation) {
      if ($variation->hasField('field_age_restricted') && !$variation->get('field_age_restricted')->isEmpty() && (bool) $variation->get('field_age_restricted')->value && empty($payload['ageConfirmed'])) {
        return ['status' => 'error', 'message' => 'Age confirmation is required for restricted items.'];
      }
    }

    $cart = $this->cartProvider->getCart($orderType, $store, $this->currentUser)
      ?: $this->cartProvider->createCart($orderType, $store, $this->currentUser);

    // Use Commerce's own createOrderItem() so the order item type, title,
    // unit_price and purchased_entity are all resolved through the standard
    // Commerce pipeline — exactly the same as a normal add-to-cart. This is
    // why the cart view renders correctly for other products but not ours:
    // manual OrderItem::create() bypasses the resolver chain entirely.
    $selectedBox = $variations[$selectedBoxId] ?? NULL;
    if ($selectedBox) {
      $orderItem = $this->cartManager->createOrderItem($selectedBox, 1);
      $this->mapBuildMetadata($orderItem, $payload);
      $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
    }

    // Add each item individually at qty 1 so Commerce stock limits are
    // respected. combine=TRUE lets Commerce merge identical variations itself.
    foreach ($itemIds as $variationId) {
      $variation = $variations[$variationId] ?? NULL;
      if (!$variation) {
        continue;
      }
      $orderItem = $this->cartManager->createOrderItem($variation, 1);
      $this->mapBuildMetadata($orderItem, $payload);
      $this->cartManager->addOrderItem($cart, $orderItem, TRUE);
    }

    $this->attachOrderMetadata($cart, $payload);
    $cart->save();

    return [
      'status' => 'ok',
      'message' => 'Your box has been added to cart.',
      'cart_id' => $cart->id(),
      'cart_url' => '/cart',
      'checkout_url' => '/checkout/' . $cart->id(),
    ];
  }

  protected function mapBuildMetadata($orderItem, array $payload): void {
    if ($orderItem->hasField('field_gift_message')) {
      $orderItem->set('field_gift_message', $payload['giftMessage'] ?? '');
    }
    if ($orderItem->hasField('field_voice_message')) {
      $orderItem->set('field_voice_message', !empty($payload['voiceMessage']));
    }
    if ($orderItem->hasField('field_surprise_mode')) {
      $orderItem->set('field_surprise_mode', !empty($payload['surpriseMode']));
    }
  }

  protected function attachOrderMetadata(OrderInterface $cart, array $payload): void {
    if ($cart->hasField('field_recipient_name')) {
      $cart->set('field_recipient_name', $payload['recipient'] ?? '');
    }
    if ($cart->hasField('field_sender_name')) {
      $cart->set('field_sender_name', $payload['sender'] ?? '');
    }
    if ($cart->hasField('field_delivery_date')) {
      $cart->set('field_delivery_date', $payload['deliveryDate'] ?? NULL);
    }
    if ($cart->hasField('field_delivery_time_slot')) {
      $cart->set('field_delivery_time_slot', $payload['timeSlot'] ?? '');
    }
    if ($cart->hasField('field_build_box_payload')) {
      $cart->set('field_build_box_payload', json_encode($payload));
    }
  }

}
