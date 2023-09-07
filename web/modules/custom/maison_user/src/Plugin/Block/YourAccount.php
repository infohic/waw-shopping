<?php

namespace Drupal\maison_user\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Url;

/**
 * Provides a 'YourAccount' block.
 *
 * @Block(
 *  id = "your_account",
 *  admin_label = @Translation("Your account"),
 *    *  context = {
 *    "user"
 *  }
 * )
 */
class YourAccount extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $user_id = \Drupal::currentUser()->id();
    $items = [
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('entity.user.canonical', ['user' => $user_id]),
        '#title' => $this->t('My account'),
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('view.commerce_user_orders.order_page', ['user' => $user_id]),
        '#title' => $this->t('Orders'),
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('commerce_order.address_book.overview', ['user' => $user_id]),
        '#title' => $this->t('Address book'),
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('entity.commerce_payment_method.collection', ['user' => $user_id]),
        '#title' => $this->t('Payment methods'),
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('commerce_wishlist.user_page', ['user' => $user_id]),
        '#title' => $this->t('Wishlist'),
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('simplenews.newsletter_subscriptions_user', ['user' => $user_id]),
        '#title' => $this->t('Newsletters'),
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('entity.user.edit_form', ['user' => $user_id]),
        '#title' => $this->t('Edit profile'),
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('user.logout'),
        '#title' => $this->t('Sign out'),
      ],
    ];

    return [
      '#theme' => 'item_list',
      '#list_type' => 'ul',
      '#items' => $items,
      '#cache' => [
        'contexts' => ['user'],
      ],
    ];
  }

}
