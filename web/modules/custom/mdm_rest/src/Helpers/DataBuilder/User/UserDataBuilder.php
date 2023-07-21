<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\User;


use Drupal;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderDataBuilder;
use Drupal\profile\Entity\Profile;
use Drupal\simplenews\Entity\Subscriber;
use Drupal\user\Entity\User;

class UserDataBuilder extends DataBuilder
{

  public function __construct(User $user)
  {
    parent::__construct();
    $fileUriGenerator = Drupal::service('file_url_generator');
    $userPicture = null;
    if ($user->get('user_picture')->entity) {
      $userPicture = $fileUriGenerator->generateAbsoluteString($user->get('user_picture')->entity->getFileUri());
    }

    $profiles = $user->customer_profiles;
    $addresses = [];
    foreach ($profiles as $profile) {
      $addresses[] = AddressBookDataBuilder::create(Profile::load($profile->target_id))->getData();
    }

    $subscriber = Subscriber::loadByUid($user->id());
    if ($subscriber) {
      $subscriptions = SubscriberDataBuilder::create($subscriber)->getData();
    }

    $orders = Drupal::entityTypeManager()
      ->getStorage('commerce_order')
      ->loadByProperties(['uid' => $user->id()]);
    $ordersData = [];
    foreach ($orders as $order) {
      if (!$order->cart->value) {
        $ordersData[] = OrderDataBuilder::create($order, false)->getData();
      }
    }

    $this->data = [
      'id' => $user->id(),
      'name' => $user->getAccountName(),
      'email' => $user->getEmail(),
      'phoneNumber' => $user->field_telephone->getString(),
      'dateOfBirth' => $user->field_date_of_birth->getString(),
      'picture' => $userPicture,
      'agreeToTerms' => (bool)$user->field_agree->getValue(),
      'subscriptions' => $subscriptions ?? null,
      'addressBook' => $addresses,
      'orders' => $ordersData,

    ];
  }

}
