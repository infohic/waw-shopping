<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Firebase;

use Drupal;
use Drupal\commerce_order\Entity\Order;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Password\DefaultPasswordGenerator;
use Drupal\mdm_rest\DataObject\Payload\PushNotificationMessage\ProductVariationPayload;
use Drupal\mdm_rest\Entity\Device;
use Drupal\mdm_rest\Entity\ProductVariationCustom;
use Drupal\mdm_rest\Helpers\DataBuilder\DeviceDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\User\UserDataBuilder;
use Drupal\mdm_rest\Helpers\UserHelper;
use Drupal\mdm_rest\Services\DeviceService;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;
use Laminas\Diactoros\Response\JsonResponse;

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
