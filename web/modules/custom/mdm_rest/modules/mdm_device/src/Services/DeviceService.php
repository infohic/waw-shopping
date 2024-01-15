<?php

namespace Drupal\mdm_device\Services;

use Drupal\mdm_device\Repository\DeviceRepository;
use GuzzleHttp\Client;

class DeviceService
{

  protected Client $googleApiClient;
  protected DeviceRepository $deviceRepository;

  public function __construct()
  {
    $this->googleApiClient = new Client([
      'base_uri' => 'https://fcm.googleapis.com/',
      'headers' => [
        'Authorization' => 'key=' .
          'AAAAnbkKFYY:APA91bH8YFRPKxLBuCdoqwFWh3mr6aZP430cEMDjEGQXLyQAuwdSf7CC_x0IjxsUmDdzokqQUdwIfUdX03O-bOoSXkUrBgJJFJW49HBv1PR24A0__0hJaGxO-mzB1NQtk-0uwZcScSxJ',
        'Content-Type' => 'application/json',
      ],
    ]);

    $this->deviceRepository = new DeviceRepository();
  }

  public function pushNotificationByCurrentUser($message, $additionalData = null){
    $userId = \Drupal::currentUser()->id();
    $ids = $this->deviceRepository->getTokensOfAllSubscribedDevicesByUser($userId);

    if($ids) {
      return $this->googleApiClient->post('fcm/send', [
        'json' => [
          'registration_ids' => $ids,
          'notification' => $message,
          'data' => $additionalData,
        ]
      ])->getBody()->getContents();
    }
    return [];
  }

  public function pushNotification($message, $additionalData = null){
    $ids = $this->deviceRepository->getTokensOfAllSubscribedDevices();

    if ($ids) {
      $idChunks = array_chunk($ids, 500);
      $responses = [];
      foreach ($idChunks as $chunk) {
        $response = $this->sendNotificationChunk($chunk, $message, $additionalData);
        $responses[] = $response;
      }

      return $responses;
    }

    return [];
  }

  private function sendNotificationChunk($registrationIds, $message, $additionalData = null) {
    return $this->googleApiClient->post('fcm/send', [
      'json' => [
        'registration_ids' => $registrationIds,
        'notification' => $message,
        'data' => $additionalData,
      ]
    ])->getBody()->getContents();
  }


}
