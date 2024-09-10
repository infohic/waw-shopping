<?php

namespace Drupal\mdm_device\Services;

use Drupal\Core\Site\Settings;
use Drupal\mdm_device\Repository\DeviceRepository;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\Middleware\AuthTokenMiddleware;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\HandlerStack;

class DeviceService
{
  protected Client $googleApiClient;
  protected DeviceRepository $deviceRepository;

  public function __construct(DeviceRepository $deviceRepository) {
    // Get the firebase json from settings
    $firebase_json = Settings::get('firebase_json');
    $json = json_decode($firebase_json, true);

    // Load credentials from the JSON array
    $credentials = new ServiceAccountCredentials(
      ['https://www.googleapis.com/auth/firebase.messaging'],
      $json
    );

    // Create a Guzzle handler stack and push the AuthTokenMiddleware
    $this->authToken = $credentials->fetchAuthToken()['access_token'] ?? '';

    // Initialize the Google API client with the base URI and handler stack
    $this->googleApiClient = new Client([
      'base_uri' => 'https://fcm.googleapis.com/v1/',
      'headers' => [
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer ' . $this->authToken,
      ],
    ]);

    $this->deviceRepository = $deviceRepository;
  }

  public function pushNotificationByCurrentUser($message, $additionalData = null)
  {
    $userId = \Drupal::currentUser()->id();
    $ids = $this->deviceRepository->getTokensOfAllSubscribedDevicesByUser($userId);

    if ($ids) {
      return $this->sendNotification($ids, $message, $additionalData);
    }

    return [];
  }

  public function pushNotification($message, $additionalData = null)
  {
    $ids = $this->deviceRepository->getTokensOfAllSubscribedDevices();

    if ($ids) {
      $responses = [];
      foreach ($ids as $id) {
        $response = $this->sendNotification($id, $message, $additionalData);
        $responses[] = $response;
      }

      return $responses;
    }

    return [];
  }

  private function sendNotification($token, $message, $additionalData = null)
  {
    // Prepare the message payload according to the HTTP v1 API format
    $payload = [
      'message' => [
        'token' => $token,
        'notification' => $message,
        'data' => $additionalData,
      ]
    ];

    try {
      $response = $this->googleApiClient->post('https://fcm.googleapis.com/v1/projects/waw-shopping-338809/messages:send', [
        'json' => $payload,
      ]);

      return $response->getBody()->getContents();
    } catch (GuzzleException $e) {
      \Drupal::logger('mdm_device')->error('Notification send failed: @message', ['@message' => $e->getMessage()]);
      return [];
    }
  }
}
