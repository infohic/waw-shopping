<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\User;


use Drupal;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderDataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\profile\Entity\Profile;
use Drupal\user\Entity\User;

class UserDataBuilder extends DataBuilder
{

  public function __construct(User $user)
  {
    parent::__construct();
    $userPicture = DataHelper::getImageAbsoluteSrc($user->user_picture);

    $profiles = $user->customer_profiles;
    $addresses = [];
    foreach ($profiles as $profile) {
      $addresses[] = AddressBookDataBuilder::create(Profile::load($profile->target_id))->getData();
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

    $userEmail = $user->getEmail();
    $lists = mailchimp_get_lists();
    foreach ($lists as $list) {
      if ($list->name === 'WAW Beauty') {
        $listId = $list->id;
      } else {
        $listId = '1619274b95';
      }
    }
    $userSubscribed = mailchimp_is_subscribed($listId, $userEmail);

    if ($userSubscribed === TRUE) {
      $subscriptions = TRUE;
    } else {
      $subscriptions = FALSE;
    }

    $socials = [
      'google' => $user->google_social_id->value ?? null,
      'tiktok' => $user->tiktok_social_id->value ?? null,
      'facebook' => $user->facebook_social_id->value ?? null,
      'linkedin' => $user->linkedin_social_id->value ?? null,
      'instagram' => $user->instagram_social_id->value ?? null,
      'apple' => $user->apple_social_id->value ?? null,
    ];

    $this->data = [
      'id' => $user->id(),
      'name' => $user->getAccountName(),
      'status' => (bool)$user->status->value,
      'email' => $user->getEmail(),
      'phoneNumber' => $user->field_telephone->getString(),
      'dateOfBirth' => $user->field_date_of_birth->getString(),
      'picture' => $userPicture,
      'agreeToTerms' => (bool)$user->field_agree->getValue(),
      'subscriptions' => $subscriptions ?? null,
      'addressBook' => $addresses,
      'socials' => $socials,
      'orders' => $ordersData,

    ];
  }

}
