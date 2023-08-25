<?php

namespace Drupal\mdm_push_notification\DataObject\Payload;

use Drupal\commerce_order\Entity\Order;
use Drupal\mdm_rest\Helpers\DataHelper;

class OrderCreatedPayload
{

  protected $payload;

  public function __construct(Order $order)
  {
    $payload['title'] = "Order #".$order->getOrderNumber() ?? $order->id();
//    $payload['subtitle'] = "";

    $payload['body'] = t("Order has been created");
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
