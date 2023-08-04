<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\User;

use Drupal\rest\Plugin\ResourceBase;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Provides a resource for profile information
 *
 * @RestResource(
 *   id = "user_password_rest",
 *   label = @Translation("User Password Reset"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/user-password-reset"
 *   }
 * )
 */
class UserResetPassword extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get() {
    $email = \Drupal::request()->query->get('email');

    \Drupal::service('plugin.manager.mail')->mail('user', 'password_reset', $email);

    $response = [
      'status' => 200,
      'type' => 'User Password reset',
      'message' => t('Success'),
      'data' => 'Password has been sent!',
    ];

    return new JsonResponse($response);
  }
}
