<?php

namespace Drupal\mdm_push_notification\DataObject\Payload;

use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\mdm_rest\Helpers\DataHelper;

class GeneralPayload
{

  protected $payload;

  public function __construct($generalData)
  {
    $payload['title'] = $generalData['title'] ?? "";
//    $payload['subtitle'] = "";

    $payload['body'] = $generalData['description'] ?? "";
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
//    $payload['image'] = "";
    $payload['icon'] =  DataHelper::getAbsoluteUriByPublicUri('themes/custom/maison/images/m_icon.ico');

    $this->payload = $payload;
  }

  public function getPayload()
  {
    return $this->payload;
  }

}
