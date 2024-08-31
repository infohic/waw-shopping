<?php

namespace Drupal\maison_user\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\Context\ContextDefinition;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;

/**
 * Provides a 'YourAccount' block.
 *
 * @Block(
 *  id = "your_account",
 *  admin_label = @Translation("Your account"),
 *  context_definitions = {
 *    "user" = @ContextDefinition("entity:user", label = @Translation("User"))
 *  }
 * )
 */
class YourAccount extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The current user.
   *
   * @var AccountProxyInterface
   */
  protected $currentUser;

  /**
   * Constructs a new YourAccount block.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param AccountProxyInterface $current_user
   *   The current user.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, AccountProxyInterface $current_user) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('current_user')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $user_id = $this->currentUser->id();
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
        '#url' => Url::fromRoute('entity.user.edit_form', ['user' => $user_id]),
        '#title' => $this->t('Edit profile'),
      ],
      [
        '#type' => 'link',
        '#url' => Url::fromRoute('user.logout'),
        '#title' => $this->t('Log out'),
      ],
    ];

    return [
      '#theme' => 'item_list',
      '#list_type' => 'ul',
      '#items' => $items,
    ];
  }

}
