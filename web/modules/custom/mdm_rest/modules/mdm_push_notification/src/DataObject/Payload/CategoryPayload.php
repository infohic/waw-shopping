<?php

namespace Drupal\mdm_push_notification\DataObject\Payload;

use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\taxonomy\Entity\Term;

class CategoryPayload
{

  protected $payload;

  public function __construct(Term $category)
  {
    $payload['title'] = $category->getName() ?? "";
//    $payload['subtitle'] = "";

    $payload['body'] = $category->getDescription() ?? "";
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
    $payload['image'] = DataHelper::getImageAbsoluteSrc($category->field_image) ?? "";
    $payload['icon'] =  DataHelper::getAbsoluteUriByPublicUri('themes/custom/maison/images/m_icon.ico');

    $this->payload = $payload;
  }

  public function getPayload()
  {
    return $this->payload;
  }

}
