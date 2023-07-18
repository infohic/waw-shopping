<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\simplenews\Entity\Subscriber;
use Drupal\user\Entity\User;

class SubscriberDataBuilder extends DataBuilder
{

  public function __construct(Subscriber $subscriber)
  {
    parent::__construct();

    $subscriptions = $subscriber->getSubscribedNewsletterIds();
    $subscriptionsData = [];
    foreach ($subscriptions as $subscription) {
      $subscriptionsData['id'][] = $subscription;
      $subscriptionsData['status'][] = (bool)$subscriber->getSubscription($subscription)->status;
    }

    $this->data = $subscriptionsData;
  }

}
