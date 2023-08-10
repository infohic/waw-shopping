<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\User;

use CommerceGuys\Addressing\Country\Country;
use CommerceGuys\Addressing\Country\CountryRepository;
use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Drupal\address\LabelHelper;
use Drupal\Core\Password\DefaultPasswordGenerator;
use Drupal\Core\Password\PhpassHashedPassword;
use Drupal\mdm_rest\Helpers\UserHelper;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "user_login",
 *   label = @Translation("User login"),
 *   uri_paths = {
 *     "create" = "/api/v1/login"
 *   }
 * )
 */
class UserLogin extends ResourceBase
{

  /**
   * Responds to POST requests.
   */
  public function post($data)
  {
    $searchValue = $data['name'];
    $password = $data['pass'];

    $query = \Drupal::entityQuery('user');

    $orGroup = $query->orConditionGroup();
    $orGroup->condition('name', $searchValue, '=');
    $orGroup->condition('mail', $searchValue, '=');

    $query->condition($orGroup);

    $result = $query->execute();

    if($result) {
      $findUser = User::load(reset($result));

      if($findUser->get('status')->value) {

        /** @var PhpassHashedPassword $passwordChecker */
        $passwordChecker = \Drupal::service('password');

        if ($passwordChecker->check($password, $findUser->getPassword())) {
          user_login_finalize($findUser);
          $data = UserHelper::getDataLogin($findUser);
          return new JsonResponse($data, 200);
        } else {
          return new JsonResponse([
            'status' => 200,
            'type' => 'User Login',
            'message' => t('Wrong credentials!'),
            'data' => null,
          ], 200);
        }
      }
      else{
        return new JsonResponse([
          'status' => 200,
          'type' => 'User Login',
          'message' => t("User doesn't exist"),
          'data' => null,
        ], 200);
      }
    }
    return new JsonResponse([
      'status' => 200,
      'type' => 'User Login',
      'message' => t("Can't find user!"),
      'data' => null,
    ], 200);
  }
}
