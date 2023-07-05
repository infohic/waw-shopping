<?php

namespace Drupal\mdm_product_page\Plugin\Block;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_product_review\Form\ProductReviewForm;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManager;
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
class ProductDetailsBlock extends BlockBase
{

  /**
   * {@inheritdoc}
   */
  public function build()
  {
    $build = [];
    $build['#theme'] = 'product_details';

    $product = \Drupal::request()->attributes->get('commerce_product');
    if ($product instanceof Product) {
      $requestStack = \Drupal::service('request_stack');
      $request = $requestStack->getCurrentRequest();

      $variationId = $request->query->get('v');
      $variation = ProductVariation::load($variationId);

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
    }

    return $build;
  }

}
