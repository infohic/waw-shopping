<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Firebase;

use Drupal;
use Drupal\commerce_order\Entity\Order;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Password\DefaultPasswordGenerator;
use Drupal\mdm_rest\Entity\Device;
use Drupal\mdm_rest\Helpers\DataBuilder\DeviceDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\User\UserDataBuilder;
use Drupal\mdm_rest\Helpers\UserHelper;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "update_device",
 *   label = @Translation("Update Device"),
 *   uri_paths = {
 *     "create" = "/api/v1/update-device"
 *   }
 * )
 */
class UpdateDevice extends ResourceBase
{

  /**
   * Responds to POST requests.
   */
  public function post($data)
  {
    $fingerprint = $data['fingerprint'];
    $operatingSystem = $data['operatingSystem'];
    $firebaseToken = $data['firebaseToken'];
    $pushStatus = $data['pushStatus'];

    $devices = \Drupal::entityTypeManager()->getStorage('device')->loadByProperties([
      'fingerprint' => $fingerprint
    ]);

    if($devices) {
      /** @var Device $device */
      $device = reset($devices);
      $device
        ->setOperatingSystem($operatingSystem)
        ->setFirebaseToken($firebaseToken)
        ->setPushStatus($pushStatus)
        ->save();
      return new JsonResponse([
        'status' => 200,
        'type' => 'Device Updated',
        'message' => t("Success"),
        'data' => DeviceDataBuilder::create($device)->getData(),
      ], 200);
    }


    return new JsonResponse([
      'status' => 200,
      'type' => 'Device Updated',
      'message' => t("Device not found"),
      'data' => null,
    ], 200);
  }
}
