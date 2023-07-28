<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;


use Drupal\Core\Url;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\node\Entity\Node;
use Drupal\commerce_product\Entity\ProductVariation;

class HomepageGalleryDataBuilder extends DataBuilder
{

  public function __construct(Node $node)
  {
    parent::__construct();
    $fileGenerator = \Drupal::service('file_url_generator');
    if ($node->field_image->entity) {
      $imageSrc = $fileGenerator->generateAbsoluteString($node->field_image->entity->uri->value);
    }
    if ($node->field_gallery_link->uri) {
      $galleryLink = $node->field_gallery_link->uri;
      $route = Url::fromUri($galleryLink);
      $params = $route->getRouteParameters();
    }

    $link = $node->field_gallery_link->uri;

    $url_components = parse_url($link);

    $pathSegments = explode('/', $url_components['path']);

    parse_str($url_components['query'], $params);
    $linkData = null;
    if ($params['v']) {
      $linkData['linkType'] = 'product';
      $linkData['linkId'] = ProductVariation::load($params['v'])->getProductId();
    } elseif (str_contains($url_components['path'], 'category')) {
      $linkData['linkType'] = 'category';
      $linkData['linkId'] = preg_replace('/[^0-9]/', '', $url_components['path']);
    } elseif (str_contains($url_components['path'], 'collection')) {
      $linkData['linkType'] = 'collection';
      $linkData['linkId'] = preg_replace('/[^0-9]/', '', $url_components['path']);
    }
    $brandIndex = array_search('brand', $pathSegments);

    $this->data = [
      'link' => $galleryLink ?? null,
      'image' => $imageSrc ?? null,
    ];
    $this->data['brandName'] = $pathSegments[$brandIndex + 1];
    if ($linkData['linkType'] == null && $this->data['brandName'] != null) {
      $linkData['linkType'] = 'brand';
    }
    $this->data['linkId'] = $linkData['linkId'];
    $this->data['linkType'] = $linkData['linkType'];
  }

}
