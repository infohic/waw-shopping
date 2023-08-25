<?php

namespace Drupal\mdm_push_notification\EventSubscriber;

use Drupal\commerce_order\Event\OrderEvent;
use Drupal\Console\Bootstrap\Drupal;
use Drupal\mdm_device\Services\DeviceService;
use Drupal\mdm_push_notification\DataObject\Payload\OrderCreatedPayload;
use Drupal\mdm_push_notification\DataObject\Payload\OrderPaidPayload;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class CommerceSubscriber implements EventSubscriberInterface
{

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array
  {
    $events['commerce_order.commerce_order.create'] = ['createdOrder'];
    $events['commerce_order.order.paid'] = ['paidOrder'];
    return $events;
  }

  public function createdOrder(OrderEvent $event) {
    $order = $event->getOrder();
    $deviceService = new DeviceService();
    $message = (new OrderCreatedPayload($order))->getPayload();

//    \Drupal::logger('test')->notice(json_encode($message));

//    $deviceService->pushNotificationByCurrentUser($message);
  }

  public function paidOrder(OrderEvent $event) {
    $order = $event->getOrder();
    $deviceService = new DeviceService();
    $message = (new OrderPaidPayload($order))->getPayload();

    \Drupal::logger('test')->notice(json_encode($message));

    $deviceService->pushNotificationByCurrentUser($message);
  }


}
