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
 *   id = "social_register",
 *   label = @Translation("Social register"),
 *   uri_paths = {
 *     "create" = "/api/v1/social-register"
 *   }
 * )
 */
class SocialRegister extends ResourceBase
{

  /**
   * Responds to POST requests.
   */
  public function post($data)
  {

    $socialId = $data['socialId'];
    $name = $data['name'];
    $email = $data['email'];

    $findUser = \Drupal::entityQuery('user')
      ->condition('mail', $email)
      ->condition('name', $name)
      ->execute();

    if (!empty($findUser)) {
      $user = User::load(reset($findUser));
    }

    if (empty($findUser)) {
      /** @var DefaultPasswordGenerator $passwordGenerator */
      $passwordGenerator = \Drupal::service('password_generator');
      $password = $passwordGenerator->generate(12);

      $user = User::create([
        'name' => $name,
        'mail' => $email ?: $name . '@example.com',
        'pass' => $password,
        'field_social_id' => $socialId,
        'status' => 1,
        'created' => \Drupal::time()->getRequestTime(),
      ]);
      $user->save();
    }

    dd($user);

    $response = [
      'status' => 200,
      'type' => 'Social login',
      'message' => t('Success'),
      'data' => $data,
    ];
    return new JsonResponse($response, 200);
  }
}
