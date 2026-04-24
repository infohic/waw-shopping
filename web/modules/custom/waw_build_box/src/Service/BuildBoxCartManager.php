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

    $group_id = $this->generateGroupId();

    \Drupal::logger('waw_build_box')->debug(
      'addBuildToCart: generated group_id "@gid" for order @oid.',
      ['@gid' => $group_id, '@oid' => $cart->id()]
    );

    // Set group metadata BEFORE addOrderItem so the first DB save already
    // includes field_build_box_group. addOrderItem() calls $orderItem->save()
    // internally — if the field isn't set yet that save persists a blank
    // group ID, and Commerce's order refresh reloads from that stale snapshot.
    $box = $variations[$selectedBoxId];
    $orderItem = $this->cartManager->createOrderItem($box, 1);
    $this->applyFinalPrice($orderItem, $box);
    $this->mapBuildMetadata($orderItem, $payload, $group_id);
    $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
    $orderItem->save();

    \Drupal::logger('waw_build_box')->debug(
      'addBuildToCart: BOX order item @id saved with group "@gid". has_field=@hf field_value=@fv',
      [
        '@id'  => $orderItem->id(),
        '@gid' => $group_id,
        '@hf'  => $orderItem->hasField('field_build_box_group') ? 'yes' : 'NO',
        '@fv'  => $orderItem->hasField('field_build_box_group') ? $orderItem->get('field_build_box_group')->value : 'N/A',
      ]
    );

    foreach ($itemIds as $id) {
      $variation = $variations[$id];
      $orderItem = $this->cartManager->createOrderItem($variation, 1);
      $this->applyFinalPrice($orderItem, $variation);
      $this->mapBuildMetadata($orderItem, $payload, $group_id);
      $this->cartManager->addOrderItem($cart, $orderItem, FALSE);
      $orderItem->save();

      \Drupal::logger('waw_build_box')->debug(
        'addBuildToCart: ITEM order item @id (variation @vid) saved with group "@gid". has_field=@hf field_value=@fv',
        [
          '@id'  => $orderItem->id(),
          '@vid' => $id,
          '@gid' => $group_id,
          '@hf'  => $orderItem->hasField('field_build_box_group') ? 'yes' : 'NO',
          '@fv'  => $orderItem->hasField('field_build_box_group') ? $orderItem->get('field_build_box_group')->value : 'N/A',
        ]
      );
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

  protected function applyFinalPrice($orderItem, $variation): void {
    if (!$variation->hasField('field_final_price') || $variation->get('field_final_price')->isEmpty()) {
      return;
    }
    $price_item = $variation->get('field_final_price')->first();
    if (!$price_item) {
      return;
    }
    $number = $price_item->get('number')->getValue();
    $currency_code = $price_item->get('currency_code')->getValue();
    if (!$number || !$currency_code) {
      return;
    }
    $final_price = new \Drupal\commerce_price\Price($number, $currency_code);
    $orderItem->setUnitPrice($final_price, TRUE);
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
