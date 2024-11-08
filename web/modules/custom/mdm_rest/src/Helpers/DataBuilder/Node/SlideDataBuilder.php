<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;

use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\jsonapi\JsonApiResource\Data;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\node\Entity\Node;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\views\Views;

class SlideDataBuilder extends DataBuilder
{

  public function __construct(Paragraph $slide)
  {
    parent::__construct();
    $fileUrlGenerator = \Drupal::service('file_url_generator');
    $imageSrc = DataHelper::getImageAbsoluteSrc($slide->field_image);

    $videoLink = $slide->field_video->getString();
    $videoFileID = $slide->field_video_file->target_id;
    if ($videoFileID) {
      $videoFile = File::load($videoFileID);
      if ($videoFile) {
        $uri = $videoFile->getFileUri();
        $videoFileURL = $fileUrlGenerator->generateAbsoluteString($uri);
      }
    }
    $videoProvider = DataHelper::getVideoProviderFromVideoLink($videoLink);
    $showOnMobile = (bool)$slide->field_show_on_mobile->getString();

    $link = $slide->field_slide_link->uri;

    [
      'linkType' => $linkType,
      'linkId' => $linkId,
      'product_ids' => $productIds,
    ] = LinkDataBuilder::create($link)->getData();

    $this->data['link'] = $link ?? null;
    $this->data['showOnMobile'] = $showOnMobile;
    $this->data['linkId'] = $linkId ?? null;
    $this->data['linkType'] = $linkType ?? null;
    $this->data['image'] = $imageSrc;
    $this->data['provider'] = $videoProvider ?? null;
    $this->data['video'] = $videoLink ?? null;
    $this->data['videoFile'] = $videoFileURL ?? null;
    $this->data['product_ids'] = $productIds ?? null;
  }

}
