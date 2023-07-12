<?php

namespace Drupal\mdm_product_page\Plugin\Block;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_product_review\Form\ProductReviewForm;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'ProductDetailsBlock' block.
 *
 * @Block(
 *  id = "product_details",
 *  admin_label = @Translation("Product details"),
 * )
 */
class ProductDetailsBlock extends BlockBase implements ContainerFactoryPluginInterface
{

  /**
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a ProductDetailsBlock object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static(
      $configuration,
      $plugin_id,
      $plugin_definition
    );
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function build()
  {
    $build['#theme'] = 'product_details';
    $build['#attached']['library'][] = 'mdm_product_page/product_details';

    // Set cache tags based on the variation entity.
    $product = \Drupal::request()->attributes->get('commerce_product');
    if ($product instanceof Product) {
      $requestStack = \Drupal::service('request_stack');
      $request = $requestStack->getCurrentRequest();

      $variationId = $request->query->get('v');
      if ($variationId) {
        $variation = ProductVariation::load($variationId);
      } else {
        $variations = $product->getVariations();
        $variation = ProductVariation::load($variations[0]->id());
      }

      // Set the cache tags to be associated with the variation entity.
      if ($variation instanceof ProductVariation) {
        $build['#cache']['tags'] = $variation->getCacheTags();
      }

      $build['#product'] = $product;
      $build['#product_variation'] = $variation;

      if ($isAuthenticated = \Drupal::currentUser()->isAuthenticated()) {
        $review = \Drupal::entityTypeManager()->getStorage('commerce_product_review')->create([
          'product_id' => $product->id(),
          'title' => 'Review for ' . $product->getTitle(),
          'type' => 'default',
        ]);
        $form = \Drupal::service('entity.form_builder')->getForm($review, 'short');
        $form['description']['widget'][0]['#format'] = 'plain_text';
        unset($form["description"]["widget"][0]["format"]);
        $build['#review']['form'] = $form;
      }

      $args = [$product->id()];
      $view = Views::getView('product_reviews');
      $view->setArguments($args);
      $view->setDisplay('block_1');
      $view->preExecute();
      $view->execute();
      $build['#review']['list'] = $view->buildRenderable('block_1', $args);
      $count = count($view->result);
      $build['#review']['count'] = $count;
      $build['#review']['display_review'] = $count || $isAuthenticated;

      // Add cache context for the query parameter 'v'.
      $build['#cache']['contexts'][] = 'url.query_args:v';

      // Set cache max-age to 0 to avoid caching the block.
      $build['#cache']['max-age'] = 0;

      // Add cache keys for the current URL and the block plugin ID.
      $build['#cache']['keys'] = [
        'product_details',
        \Drupal::request()->getUri(),
      ];
    }

    return $build;
  }

}
