<?php

namespace Drupal\mdm_rest\Repository;

use Drupal\Core\Database\Database;
use Drupal\mdm_rest\Entity\Device;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\profile\Entity\Profile;

class DeviceRepository
{

  protected Device|null $device;

  public function __construct($id = null)
  {
    $this->device = null;
    if ($id) {
      $this->device = Device::load($id);
    }
  }

  public function getTokensOfAllSubscribedDevices()
  {
    $connection = Database::getConnection();
    $query = $connection->select('device', 'd')
      ->fields('d', ['firebaseToken'])
      ->condition('d.pushStatus', 1);

    $results = DataHelper::extractKeyValues($query->execute()->fetchAll(),'firebaseToken');

    return $results;

  }

}
