<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;

use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\taxonomy\Entity\Term;

class LinkDataBuilder extends DataBuilder
{

  public function __construct($link)
  {
    parent::__construct();

    $url_components = parse_url($link);
    $path = urldecode($url_components['path']);
    $pathSegments = explode('/', $url_components['path']);

    if (isset($url_components['query'])) {
      parse_str($url_components['query'], $params);
    } else {
      $params = [];
    }

    ['linkType' => $linkType, 'linkId' => $linkId] = DataHelper::buildLinkDataForApiFromLink($link, [
      'v' => 'product',
      'category' => 'category',
      'collection' => 'collection',
      'brands' => 'brand'
    ]);

    if ($linkType === 'brand') {
      $term = Term::load($linkId);
      if ($term) {
        $products = array_keys(\Drupal::entityTypeManager()->getStorage('commerce_product')->loadByProperties(['field_brand' => $term->getName()]));
        $productsVariations = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadByProperties(['field_brand' => $term->id()]);
        $name = $term->getName();
      }
    } elseif ($linkType === 'category') {
      $term = Term::load($linkId);
      if ($term) {
        $products = array_keys(\Drupal::entityTypeManager()->getStorage('commerce_product')->loadByProperties(['field_categories' => $term->getName()]));
        $productsVariations = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadByProperties(['field_category' => $term->id()]);
        $name = $term->getName();
      }
    } elseif ($linkType === 'product') {
      $products[] = $linkId;
      $productsVariations[] = ProductVariation::load($linkId);
    }

    if (isset($productsVariations)) {
      foreach ($productsVariations as $variation) {
        if (!in_array($productId = (int)$variation->getProductId(), $products) && $variation->status->value !== "0") {
          $productIds[] = $productId;
          $productIds = array_unique($productIds);
        }
      }
    }

    $this->data = [
      'product_ids' => $productIds ?? null,
      'linkType' => $linkType ?? null,
      'linkId' => $linkId ?? null,
      'brandName' => $name ?? null
    ];

  }

}
