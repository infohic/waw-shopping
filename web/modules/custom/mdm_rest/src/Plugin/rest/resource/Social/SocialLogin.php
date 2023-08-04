<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Social;

use CommerceGuys\Addressing\Country\Country;
use CommerceGuys\Addressing\Country\CountryRepository;
use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Drupal\address\LabelHelper;
use Drupal\Core\Password\DefaultPasswordGenerator;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "social_login",
 *   label = @Translation("Social login"),
 *   uri_paths = {
 *     "create" = "/api/v1/social-login"
 *   }
 * )
 */
class SocialLogin extends ResourceBase
{

  /**
   * Responds to POST requests.
   */
  public function post($data)
  {
    $socialId = $data['socialId'];

//    $userAuth = \Drupal::service('basic_auth.authentication.basic_auth');

    $findUser = \Drupal::entityQuery('user')
      ->condition('field_social_id', $socialId)
      ->execute();

    $findUser = User::load(reset($findUser));

//    $name = $findUser->getAccountName();
//    $email = $findUser->getEmail();

    $csrfToken = \Drupal::csrfToken()->get('rest');

    if ($findUser) {
      user_login_finalize($findUser);
    }

    $logoutRoute = \Drupal::service('router.route_provider')->getRouteByName('user.logout.http');
    $logoutPath = ltrim($logoutRoute->getPath(), '/');
    $logoutToken = \Drupal::csrfToken()->get($logoutPath);

    $data = [
      'current_user' => [
        'uid' => $findUser->id(),
        'name' => $findUser->getAccountName()
      ],
      'csrf_token' => $csrfToken,
      'logout_loken' => $logoutToken,
    ];

    return new JsonResponse($data, 200);
  }
}
