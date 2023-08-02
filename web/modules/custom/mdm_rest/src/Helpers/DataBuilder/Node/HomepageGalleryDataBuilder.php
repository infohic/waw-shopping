<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;


use Drupal\Core\Url;
use Drupal\jsonapi\JsonApiResource\Data;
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
    $imageSrc = DataHelper::getImageAbsoluteSrc($node->field_image);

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
    $this->data['image'] = $imageSrc;
    $this->data['linkId'] = $linkId;
    $this->data['linkType'] = $linkType ?? null;
  }

}
