<?php

namespace Drupal\mdm_push_notification\DataObject\Payload;

use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\mdm_rest\Helpers\DataHelper;

class ProductVariationPayload
{

  protected $payload;

  public function __construct(ProductVariationCustom $productVariation)
  {
    $payload['title'] = $productVariation->getTitle() ?? "";
//    $payload['subtitle'] = "";

    $payload['body'] = $productVariation->getShortDescription() ?? "";
//    $payload['click_action'] = "";
//    $payload['action'] = "";
//    $payload['dir'] = "";
//    $payload['badge'] = "";
//    $payload['data'] = "";
//    $payload['vibrate'] = "";
//    $payload['tag'] = "";
//    $payload['requireInteraction'] = "";
//    $payload['renotify'] = "";
//    $payload['lang'] = "";
    $payload['image'] = $productVariation->getImageUrl() ?? "";
    $payload['icon'] =  DataHelper::getAbsoluteUriByPublicUri('themes/custom/maison/images/m_icon.ico');

    $this->payload = $payload;
  }

  public function getPayload()
  {
    return $this->payload;
  }

}
