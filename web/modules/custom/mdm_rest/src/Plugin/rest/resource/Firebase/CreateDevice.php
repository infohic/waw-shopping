<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Firebase;

use Drupal\Console\Bootstrap\Drupal;
use Drupal\mdm_device\Entity\Device;
use Drupal\mdm_rest\Helpers\DataBuilder\DeviceDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\user\Entity\User;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "create_device",
 *   label = @Translation("Create Device"),
 *   uri_paths = {
 *     "create" = "/api/v1/create-device"
 *   }
 * )
 */
class CreateDevice extends ResourceBase
{

  /**
   * Responds to POST requests.
   */
  public function post($data)
  {
    $operatingSystem = $data['operatingSystem'];
    $fingerprint = $data['fingerprint'];
    $firebaseToken = $data['firebaseToken'];
    $pushStatus = $data['pushStatus'];
    $currentUser = User::load(\Drupal::currentUser()->id());

    $devices = \Drupal::entityTypeManager()->getStorage('device')->loadByProperties([
      'fingerprint' => $fingerprint
    ]);


    if($devices) {
      return new JsonResponse([
        'status' => 200,
        'type' => 'Device Create',
        'message' => t("Device already has been created"),
        'data' => null,
      ], 200);
    }

    $device = Device::create([
      'fingerprint' => $fingerprint,
      'operatingSystem' => $operatingSystem,
      'firebaseToken' => $firebaseToken,
      'pushStatus' => (bool)$pushStatus,
      'userId' => $currentUser->id(),
    ]);

    $data = DeviceDataBuilder::create($device)->getData();

    $device->save();


    return new JsonResponse([
      'status' => 200,
      'type' => 'Device Create',
      'message' => t("Success"),
      'data' => $data,
    ], 200);
  }
}
