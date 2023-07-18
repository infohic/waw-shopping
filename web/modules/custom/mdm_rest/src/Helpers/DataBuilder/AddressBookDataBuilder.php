<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_promotion\Entity\Promotion;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\profile\Entity\Profile;

class AddressBookDataBuilder extends DataBuilder {

  public function __construct(Profile $profile)
  {
    parent::__construct();

    $this->data = [
      'id' => $profile->id(),
      'isDefault' => $profile->is_default->value,
      'address' => $profile->address[0],
      'phoneNumber' => $profile->field_phone->value,
    ];
  }

}
