<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;

use Drupal\mdm_device\Entity\Device;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class DeviceDataBuilder extends DataBuilder
{

  public function __construct(Device $device)
  {
    parent::__construct();

    $this->data = [
      'fingerprint' => $device->fingerprint->value,
      'firebaseToken' => $device->firebaseToken->value,
      'pushStatus' => (bool)$device->pushStatus->value,
      'operatingSystem' => $device->operatingSystem->value
    ];
  }

}
