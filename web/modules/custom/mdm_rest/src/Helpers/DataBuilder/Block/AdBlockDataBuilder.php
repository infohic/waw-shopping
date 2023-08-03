<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Block;


use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Node\LinkDataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;

class AdBlockDataBuilder extends DataBuilder
{

  public function __construct($adblock)
  {
    parent::__construct();

    $imageSrc = DataHelper::getImageAbsoluteSrc($adblock->field_image);

    if($adblock->field_slide_link) {
      [
        'linkType' => $linkType,
        'linkId' => $linkId,
        'product_ids' => $productIds,
        'brandName' => $brandName,
      ] = LinkDataBuilder::create($adblock->field_slide_link->uri)->getData();
    }
    
    $this->data = [
      'product_ids' => $productIds ?? null,
      'image' => $imageSrc,
      'linkId' => $linkId ?? null,
      'linkType' => $linkType ?? null,
      'brandName' => $brandName ?? null
    ];

  }

}
