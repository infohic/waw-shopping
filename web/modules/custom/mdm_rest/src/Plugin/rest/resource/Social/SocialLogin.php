<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Social;

use CommerceGuys\Addressing\Country\Country;
use CommerceGuys\Addressing\Country\CountryRepository;
use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Drupal\address\LabelHelper;
use Drupal\Core\Password\DefaultPasswordGenerator;
use Drupal\mdm_rest\Helpers\UserHelper;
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

    $query = \Drupal::entityQuery('user');

    $orGroup = $query->orConditionGroup();
    $orGroup->condition('facebook_social_id', $socialId, '=');
    $orGroup->condition('instagram_social_id', $socialId, '=');
    $orGroup->condition('google_social_id', $socialId, '=');
    $orGroup->condition('linkedin_social_id', $socialId, '=');
    $orGroup->condition('apple_social_id', $socialId, '=');

    $query->condition($orGroup);

    $result = $query->execute();

    if($result) {
      $findUser = User::load(reset($result));

      if($findUser->get('status')->value) {

        user_login_finalize($findUser);
        $data = UserHelper::getDataLogin($findUser);
        return new JsonResponse($data, 200);
      } else {
        return new JsonResponse([
          'status' => 200,
          'type' => 'User Login',
          'message' => t("User doesn't exist"),
          'data' => null,
        ], 200);
      }
    }
    return new JsonResponse(['message' => "Can't find user"], 200);
  }
}
