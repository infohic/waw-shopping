<?php

namespace Drupal\maison_user\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Url;

/**
 * Provides a 'Account Navigation' block.
 *
 * @Block(
 *  id = "account_nav",
 *  admin_label = @Translation("Account Navigation"),
 *  context = {
 *    "user"
 *  }
 * )
 */
class AccountNavigation extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $user_id = \Drupal::currentUser()->id();
    $items = [
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('view.commerce_user_orders.order_page', ['user' => $user_id]),
        '#title' => $this->t('Orders'),
        '#attributes' =>['class' => ['orders']]
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('commerce_order.address_book.overview', ['user' => $user_id]),
        '#title' => $this->t('Address book'),
        '#attributes' =>['class' => ['address-book']]
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('entity.commerce_payment_method.collection', ['user' => $user_id]),
        '#title' => $this->t('Payment methods'),
        '#attributes' =>['class' => ['payment']]
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('commerce_wishlist.user_page', ['user' => $user_id]),
        '#title' => $this->t('Wishlist'),
        '#attributes' =>['class' => ['wishlist']]
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('simplenews.newsletter_subscriptions_user', ['user' => $user_id]),
        '#title' => $this->t('Newsletters'),
        '#attributes' =>['class' => ['newsletters']]
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('entity.user.edit_form', ['user' => $user_id]),
        '#title' => $this->t('Edit profile'),
        '#attributes' =>['class' => ['edit-profile']]
      ],
    ];

    return [
      '#theme' => 'account_nav',
      '#items' => $items,
      '#cache' => [
        'contexts' => ['user'],
      ],
    ];
  }

}
