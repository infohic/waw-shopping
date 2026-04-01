<?php

namespace Drupal\mdm_product_page\Plugin\Block;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\Core\Block\BlockBase;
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

    public function __construct(array $configuration, $plugin_id, $plugin_definition) {
        parent::__construct($configuration, $plugin_id, $plugin_definition);
    }

    public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
        $instance = new static($configuration, $plugin_id, $plugin_definition);
        $instance->entityTypeManager = $container->get('entity_type.manager');
        return $instance;
    }

    public function build() {
        $build['#theme'] = 'product_details';
        $build['#attached']['library'][] = 'mdm_product_page/product_details';

        $product = \Drupal::request()->attributes->get('commerce_product');
        if ($product instanceof Product) {
            $requestStack = \Drupal::service('request_stack');
            $request = $requestStack->getCurrentRequest();

            $variationId = $request->query->get('v');
            if ($variationId) {
                $variation = ProductVariation::load($variationId);
            } else {
                $variations = $product->getVariations();
                $variation = $variations ? ProductVariation::load($variations[0]->id()) : null;
            }

            if ($variation instanceof ProductVariation) {
                $build['#cache']['tags'] = $variation->getCacheTags();
            }

            $build['#product'] = $product;
            $build['#product_variation'] = $variation;

            $isAuthenticated = \Drupal::currentUser()->isAuthenticated();

            // Safely add review form if user is logged in and the default bundle exists.
            if ($isAuthenticated) {
                $bundle_storage = $this->entityTypeManager->getStorage('commerce_product_review_type');
                $default_bundle = $bundle_storage->load('default');

                if ($default_bundle) {
                    $review = $this->entityTypeManager->getStorage('commerce_product_review')->create([
                        'product_id' => $product->id(),
                        'title' => 'Review for ' . $product->getTitle(),
                        'type' => 'default',
                    ]);

                    $form = \Drupal::service('entity.form_builder')->getForm($review, 'default');

                    if (isset($form['description']['widget'][0]['#format'])) {
                        $form['description']['widget'][0]['#format'] = 'plain_text';
                        unset($form['description']['widget'][0]['format']);
                    }

                    $build['#review']['form'] = $form;
                }
            }

            // Safely render the 'product_reviews' view if it exists.
            $args = [$product->id()];
            $view = Views::getView('product_reviews');
            if ($view) {
                $view->setArguments($args);
                $view->setDisplay('block_1');
                $view->preExecute();
                $view->execute();
                $build['#review']['list'] = $view->buildRenderable('block_1', $args);
                $count = count($view->result);
                $build['#review']['count'] = $count;
                $build['#review']['display_review'] = $count || $isAuthenticated;
            } else {
                \Drupal::logger('mdm_product_page')->warning('View "product_reviews" not found.');
                $build['#review']['list'] = [];
                $build['#review']['count'] = 0;
                $build['#review']['display_review'] = $isAuthenticated;
            }

            // Cache settings
            $build['#cache']['contexts'][] = 'url.query_args:v';
            $build['#cache']['max-age'] = 0;
            $build['#cache']['keys'] = [
                'product_details',
                \Drupal::request()->getUri(),
            ];
        }

        return $build;
    }
}
