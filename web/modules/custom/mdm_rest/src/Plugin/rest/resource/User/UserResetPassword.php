<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\User;

use Drupal\Core\Entity\EntityFieldManager;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Password\DefaultPasswordGenerator;
use Drupal\Core\Render\Markup;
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
    $user = user_load_by_mail($email);

    if (!$user) {
      // Return an error response if the user with the provided email doesn't exist.
      $response = [
        'status' => 404,
        'type' => 'User Password reset',
        'message' => t('User not found.'),
        'data' => NULL,
      ];
      return new JsonResponse($response);
    }

    /** @var DefaultPasswordGenerator $passwordGenerator */
    $passwordGenerator = \Drupal::service('password_generator');
    $password = $passwordGenerator->generate(12);

    // Send the random password via email.
    $mailManager = \Drupal::service('plugin.manager.mail');
    $siteName = \Drupal::config('system.site')->get('name');
    $userAccountName = $user->getAccountName();
    $params['message'] = Markup::create("
          <p>Hi $userAccountName,</p>
          <p>You have requested a password reset for your account.</p>
          <p>Your new password:</p>
          <b>$password</b>
          <p>If you did not request a password reset, please ignore this email.</p>
          <p>Thanks,</p>
          $siteName
    ");
    $params['title'] = "Password reset!";
    $langcode = \Drupal::currentUser()->getPreferredLangcode();

    $mailManager->mail('mdm_rest', 'simple_password_reset', $email, $langcode, $params, NULL, TRUE);

    $user->setPassword($password);
    $user->save();

    $response = [
      'status' => 200,
      'type' => 'User Password reset',
      'message' => t('Success'),
      'data' => 'Password has been reset and sent to the user!',
    ];

    return new JsonResponse($response);
  }
}
