<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;


use Drupal\Core\Url;
use Drupal\jsonapi\JsonApiResource\Data;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\node\Entity\Node;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\views\Views;

class SliderDataBuilder extends DataBuilder
{

  public function __construct(Paragraph $slide)
  {
    parent::__construct();
    $fileGenerator = \Drupal::service('file_url_generator');
    if (!empty($slide->get('field_image')->entity)) {
      $imageSrc = $fileGenerator->generateAbsoluteString($slide->get('field_image')->entity->getFileUri());
    }

    $videoLink = $slide->field_video->getString();
    $videoProvider = DataHelper::getVideoProviderFromVideoLink($videoLink);
    $showOnMobile = (bool)$slide->field_show_on_mobile->getString();

    $link = $slide->field_slide_link->uri;

    [
      'linkType' => $linkType,
      'linkId' => $linkId,
      'product_ids' => $productIds,
      'brandName' => $brandName,
    ] = LinkDataBuilder::create($link)->getData();

    $this->data['link'] = $link ?? null;
    $this->data['showOnMobile'] = $showOnMobile;
    $this->data['linkId'] = $linkId ?? null;
    $this->data['brandName'] = $brandName ?? null;
    $this->data['product_ids'] = $productIds ?? null;
    $this->data['linkType'] = $linkType ?? null;
    $this->data['image'] = $imageSrc ?? null;
    $this->data['provider'] = $videoProvider ?? null;
    $this->data['video'] = $videoLink ?? null;
  }

}
