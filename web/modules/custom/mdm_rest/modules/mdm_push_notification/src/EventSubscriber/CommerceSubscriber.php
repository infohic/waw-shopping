<?php

namespace Drupal\mdm_push_notification\EventSubscriber;

use Drupal\commerce_order\Event\OrderEvent;
use Drupal\mdm_device\Services\DeviceService;
use Drupal\mdm_push_notification\DataObject\Payload\OrderCreatedPayload;
use Drupal\mdm_push_notification\DataObject\Payload\OrderPaidPayload;
use Drupal\state_machine\Event\WorkflowTransitionEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class CommerceSubscriber implements EventSubscriberInterface
{

  /**
   * This method is called whenever the commerce_order.place.post_transition event is
   * dispatched.
   *
   * @return array
   */
  public static function getSubscribedEvents(): array
  {
    $events['commerce_order.place.post_transition'] = ['placedOrder'];
    return $events;
  }

  public function placedOrder(WorkflowTransitionEvent $event) {
    $order = $event->getEntity();
    $deviceService = new DeviceService();
//    $message = (new OrderPaidPayload($order))->getPayload();

//    \Drupal::logger('test')->notice(json_encode($message));
//
//    $deviceService->pushNotificationByCurrentUser($message);
  }


}
