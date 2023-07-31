<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;


use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;

class LinkDataBuilder extends DataBuilder
{

  public function __construct($link)
  {
    parent::__construct();

    $url_components = parse_url($link);
    $path = urldecode($url_components['path']);
    $pathSegments = explode('/', $url_components['path']);
    parse_str($url_components['query'], $params);

    ['linkType' => $linkType, 'linkId' => $linkId] = DataHelper::buildLinkDataForApiFromLink($link, [
      'v' => 'product',
      'category' => 'category',
      'collection' => 'collection',
    ]);

    $brandName = DataHelper::findWordAfterFirstSpecificWord('brand', $pathSegments);
    if ($linkType == null && $brandName != null) {
      $linkType = 'brand';
    }

    if ($linkType == null && (str_contains($path, 'shop'))) {
      $linkType = 'shop';
      $shopProducts = DataHelper::getProductsFromView('shop', 'default');
    }

    $this->data = [
      'product_ids' => $shopProducts ?? null,
      'linkType' => $linkType ?? null,
      'linkId' => $linkId,
      'brandName' => $brandName
    ];

  }

}
