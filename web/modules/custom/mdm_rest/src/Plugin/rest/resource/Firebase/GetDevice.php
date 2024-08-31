<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Firebase;

use Drupal\mdm_rest\Helpers\DataBuilder\DeviceDataBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "get_device",
 *   label = @Translation("Get Device"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/get-device"
 *   }
 * )
 */
class GetDevice extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $fingerprint = \Drupal::request()->query->get('fingerprint');

    $devices = \Drupal::entityTypeManager()->getStorage('device')->loadByProperties([
      'fingerprint' => $fingerprint
    ]);

    if($devices) {
      $device = reset($devices);
      return new JsonResponse([
        'status' => 200,
        'type' => 'Device Get',
        'message' => t("Success"),
        'data' => DeviceDataBuilder::create($device)->getData(),
      ], 200);
    }
    return new JsonResponse([
      'status' => 200,
      'type' => 'Device Get',
      'message' => t("Device not found"),
      'data' => null,
    ], 200);
  }
}
