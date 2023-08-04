<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\SocialAuth;

use Drupal\mdm_rest\Helpers\DataBuilder\Block\AdBlockDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Category\BrandDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Node\SlideDataBuilder;
use Drupal\node\Entity\Node;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\social_api\Plugin\NetworkManager;
use Drupal\social_auth_google\GoogleAuthManager;
use Drupal\taxonomy\Entity\Term;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Provides a frontpage featured products block.
 *
 * @RestResource(
 *   id = "google_auth_uri",
 *   label = @Translation("Google auth uri"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/google-auth-uri"
 *   }
 * )
 */
class GoogleCreateUri extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $data = [];

    /** @var NetworkManager $networkManager */
    $networkManager = \Drupal::service('plugin.network.manager');

    /** @var GoogleAuthManager $googleAuthManager */
    $googleAuthManager = \Drupal::service('social_auth_google.manager');


    $client = $networkManager->createInstance('social_auth_google')->getSdk();

    $googleAuthManager->setClient($client);

    $authUri = $googleAuthManager->getAuthorizationUrl();

    $response = [
      'status' => 200,
      'type' => 'Auth uri google',
      'message' => t('Success'),
      'data' => $authUri ?? null,
    ];
    return new JsonResponse($response, 200);
  }
}
