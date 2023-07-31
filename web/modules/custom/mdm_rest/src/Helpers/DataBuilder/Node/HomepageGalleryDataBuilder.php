<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;


use Drupal\Core\Url;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\node\Entity\Node;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\views\Views;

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
    }

    $link = $node->field_gallery_link->uri;

    [
      'linkType' => $linkType,
      'linkId' => $linkId,
      'product_ids' => $productIds,
      'brandName' => $brandName,
    ] = LinkDataBuilder::create($link)->getData();

    $this->data['link'] = $galleryLink ?? null;
    $this->data['brandName'] = $brandName ?? null;
    $this->data['product_ids'] = $productIds ?? null;
    $this->data['image'] = $imageSrc ?? null;
    $this->data['linkId'] = $linkId;
    $this->data['linkType'] = $linkType ?? null;
  }

}
