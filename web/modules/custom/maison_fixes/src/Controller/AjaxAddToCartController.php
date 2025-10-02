<?php

namespace Drupal\maison_fixes\Controller;

use Drupal\block\Entity\Block;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_store\Entity\Store;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\Core\Site\Settings;
use Symfony\Component\HttpFoundation\JsonResponse;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Drupal\Core\Routing\TrustedRedirectResponse;

/**
 * Class AjaxAddToCartController.
 */
class AjaxAddToCartController extends ControllerBase
{

  /**
   * The cart manager.
   *
   * @var CartManagerInterface
   */
  protected $cartManager;

  /**
   * The cart provider.
   *
   * @var CartProviderInterface
   */
  protected $cartProvider;

  /**
   * Constructs a new AjaxAddToCartController object.
   *
   * @param CartManagerInterface $cart_manager
   *   The cart manager.
   * @param CartProviderInterface $cart_provider
   *   The cart provider.
   */
  public function __construct(CartManagerInterface $cart_manager, CartProviderInterface $cart_provider)
  {
    $this->cartManager = $cart_manager;
    $this->cartProvider = $cart_provider;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container)
  {
    return new static(
      $container->get('commerce_cart.cart_manager'),
      $container->get('commerce_cart.cart_provider')
    );
  }

  /**
   * AJAX callback to add a product variation to the cart.
   */
  public function add(Request $request)
  {
    $http_origin = $_SERVER['HTTP_ORIGIN'];
    $trusted_host = Settings::get('host');

    if ($http_origin === $trusted_host) {
      $stock_service = \Drupal::service('commerce_stock.service_manager');
      $product_variation_id = $request->request->get('variation_id');

      // Load the product variation.
      $product_variation = ProductVariation::load($product_variation_id);
      $available_stock = $stock_service->getStockLevel($product_variation, 'default');

      // Load the current user's cart.
      $store = Store::load(1);
      $current_user = \Drupal::currentUser();
      $cart = $this->cartProvider->getCart('default', $store, $current_user->getAccount());
      if (!$cart) {
        $cart = $this->cartProvider->createCart('default', $store, $current_user->getAccount());
      }

      $current_quantity = 0;
      foreach ($cart->getItems() as $item) {
        if ((int) $item->getPurchasedEntityId() === (int) $product_variation_id) {
          $current_quantity += (int) $item->getQuantity();
        }
      }

      if ($current_quantity >= $available_stock) {
        return new JsonResponse([
          'status' => 'error',
          'message' => t('Only @stock items available in stock.', ['@stock' => $available_stock]),
        ]);
      }

      // Add the product variation to the cart.
      $this->cartManager->addEntity($cart, $product_variation);

      // Update the cart block if present
      $entity_type_manager = \Drupal::entityTypeManager();
      $block_storage = $entity_type_manager->getStorage('block');
      /** @var Block[] $cart_blocks */
      $cart_blocks = $block_storage->loadByProperties(['plugin' => 'commerce_cart']);
      if (count($cart_blocks) == 0) {
        return '';
      }
      $cart_block = reset($cart_blocks);
      $build = $cart_block->getPlugin()->build();
      $response = new AjaxResponse();
      $response->addCommand(new HtmlCommand('.cart--cart-block', \Drupal::service('renderer')->render($build)));
      $commands = $response->getCommands();
      $commands = reset($commands);
      $html = $commands['data'];

      // Return a JSON response.
      return new JsonResponse(['status' => 'success', 'cart_block_html' => $html]);
    }

    return new JsonResponse(['status' => 'error']);
  }

  /**
   * Redirects to the order information page for the given checkout ID.
   *
   * @param string $checkout_id
   *   The checkout ID passed from the route.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirects to the order information page or login page.
   */
  public function redirectToOrder($checkout_id) {
    // Log the checkout ID for debugging.
    \Drupal::logger('maison_fixes')->notice('Redirecting checkout ID: ' . $checkout_id);

    // Check if the user is anonymous.
    $current_user = \Drupal::currentUser();

    if ($current_user->isAnonymous()) {
      // Use TrustedRedirectResponse for better security.
      $url = '/checkout/' . $checkout_id . '/order_information';
      return new TrustedRedirectResponse($url);
    }

    // Redirect logged-in users to the order information page.
    return $this->redirect('commerce_checkout.form', ['commerce_order' => $checkout_id, 'step' => 'order_information']);
  }
}
