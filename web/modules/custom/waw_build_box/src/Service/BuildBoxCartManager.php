<?php

namespace Drupal\waw_build_box\Service;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\commerce_order\Entity\OrderItem;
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
    // Validate unique IDs only, but keep product duplicates for quantity counting.
    $uniqueVariationIds = array_values(array_unique(array_merge([$selectedBoxId], $itemIds)));

    if (!$selectedBoxId || empty($itemIds)) {
      return ['status' => 'error', 'message' => 'Please select a box and at least one item.'];
    }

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

    $cart = $this->cartProvider->getCart($orderType, $store, $this->currentUser) ?: $this->cartProvider->createCart($orderType, $store, $this->currentUser);

    // Add selected box as its own line item (quantity 1).
    $selectedBox = $variations[$selectedBoxId] ?? NULL;
    if ($selectedBox) {
      $orderItem = OrderItem::create([
        'type' => 'default',
        'purchased_entity' => $selectedBox,
        'quantity' => '1',
        'title' => $selectedBox->label(),
        'unit_price' => $selectedBox->getPrice(),
      ]);
      $this->mapBuildMetadata($orderItem, $payload);
      $orderItem->save();
      $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
    }

    // Group duplicate products from cart and add with quantity.
    $variationQuantities = array_count_values(array_map('strval', $itemIds));
    foreach ($variationQuantities as $variationId => $quantity) {
      $variation = $variations[$variationId] ?? NULL;
      if (!$variation) {
        continue;
      }
      $orderItem = OrderItem::create([
        'type' => 'default',
        'purchased_entity' => $variation,
        'quantity' => (string) $quantity,
        'title' => $variation->label(),
        'unit_price' => $variation->getPrice(),
      ]);
      $this->mapBuildMetadata($orderItem, $payload);
      $orderItem->save();
      $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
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
