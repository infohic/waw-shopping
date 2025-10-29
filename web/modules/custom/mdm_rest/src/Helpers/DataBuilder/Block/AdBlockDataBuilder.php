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

   if (!$adblock->field_image->isEmpty()) {
   $file = $adblock->field_image->entity;
   $uri = $file->getFileUri();

   // Use the new file URL generator service (Drupal 10 way)
   $file_url_generator = \Drupal::service('file_url_generator');
   $imageSrc = $file_url_generator->generateString($uri);
   if (strpos($imageSrc, 'http') === 0) {
     $parsed = parse_url($imageSrc);
     $imageSrc = $parsed['path'] ?? $imageSrc;
   }
  } else {
  $imageSrc = null;
  }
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
