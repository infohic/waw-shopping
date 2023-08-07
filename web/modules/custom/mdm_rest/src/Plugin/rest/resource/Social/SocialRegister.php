<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Social;

use Drupal\commerce_order\Entity\Order;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Password\DefaultPasswordGenerator;
use Drupal\mdm_rest\Helpers\UserHelper;
use Drupal\rest\Plugin\ResourceBase;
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
    $socialsNames = array_keys($data['socials']);

    $name = $data['name'];
    $email = $data['email'];

    $findUser = \Drupal::entityQuery('user')
      ->condition('mail', $email)
      ->condition('name', $name)
      ->execute();

    if (!empty($findUser)) {
      return new JsonResponse([
        'status' => 200,
        'type' => 'User register',
        'message' => t('User already exists'),
        'data' => null,
      ], 200);
    }

    if (empty($findUser)) {
      /** @var DefaultPasswordGenerator $passwordGenerator */
      $passwordGenerator = \Drupal::service('password_generator');
      $password = $passwordGenerator->generate(12);

      $user = User::create([
        'name' => $name,
        'mail' => $email ?: $name . '@example.com',
        'pass' => $password,
        'status' => 1,
        'created' => \Drupal::time()->getRequestTime(),
      ]);

      $user->save();
      foreach ($socialsNames as $socialName){

        if($data['socials'][$socialName] != null) {

          if($data['socials'][$socialName]) {
            $query = \Drupal::entityQuery('user');
            $query->condition("{$socialName}_social_id", $data['socials'][$socialName], '=');
            $result = $query->execute();
          }

          if (!$result) {
            $user->set("{$socialName}_social_id", $data['socials'][$socialName]);
          }
        }
      }
      $user->save();
    }

    user_login_finalize($user);

    $data = UserHelper::getDataLogin($user);

    return new JsonResponse($data, 200);
  }
}
