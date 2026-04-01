<?php

namespace Drupal\mdm_wishlist\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;

class WishlistToggleController extends ControllerBase {

  public function toggle($variation) {
    $uid = $this->currentUser()->id();
    $result = mdm_wishlist_toggle_for_user($uid, $variation, 1, 'default');
    if (!empty($result['action'])) {
      $this->messenger()->addStatus($result['action'] === 'added' ? $this->t('Added to wishlist.') : $this->t('Removed from wishlist.'));
    }
    $referer = \Drupal::request()->headers->get('referer') ?: \Drupal::url('<front>');
    return new RedirectResponse($referer);
  }

  public function toggleAjax($variation) {
    $uid = $this->currentUser()->id();
    $result = mdm_wishlist_toggle_for_user($uid, $variation, 1, 'default');
    $action = !empty($result['action']) ? $result['action'] : 'none';
    $count = $this->getWishlistCount();
    $label = $this->formatPlural($count, '@count item', '@count items', ['@count' => $count]);
    return new JsonResponse([
      'action' => $action,
      'variation' => (string) $variation,
      'count' => $count,
      'label' => (string) $label,
    ]);
  }

  private function getWishlistCount(): int {
    $provider = \Drupal::service('commerce_wishlist.wishlist_provider');
    $total = 0;
    foreach ($provider->getWishlists() as $wl) {
      $total += count($wl->getItems());
    }
    return $total;
  }
}
