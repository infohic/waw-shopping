<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Social;

use Drupal;
use Drupal\commerce_order\Entity\Order;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Password\DefaultPasswordGenerator;
use Drupal\mdm_rest\Helpers\DataBuilder\User\UserDataBuilder;
use Drupal\mdm_rest\Helpers\UserHelper;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\user\Entity\User;
use Laminas\Diactoros\Response\JsonResponse;

/**
 * Provides a country resource.
 *
 * @RestResource(
 *   id = "update_socails",
 *   label = @Translation("Update Socials"),
 *   uri_paths = {
 *     "create" = "/api/v1/update-socials"
 *   }
 * )
 */
class UpdateSocials extends ResourceBase
{

  /**
   * Responds to POST requests.
   */
  public function post($data)
  {
    $user = User::load(Drupal::currentUser()->id());

    $noticeMessage = null;

    if (!$user->isAnonymous()) {
      $socialsNames = array_keys($data);
      foreach ($socialsNames as $socialName) {

        if($data[$socialName]) {
          $query = \Drupal::entityQuery('user');
          $query->condition("{$socialName}_social_id", $data[$socialName], '=');
          $result = $query->execute();
        }

        if (!$result) {
          $user->set("{$socialName}_social_id", $data[$socialName]);
          $user->save();
        } else {
          $noticeMessage = "This social {$socialName} with id {$data[$socialName]} already created.";
        }
      }
      $data = UserDataBuilder::create($user)->getData();
    }

    $response = [
      'status' => 200,
      'type' => 'User Update Social',
      'message' => $noticeMessage ?? t('Success'),
      'data' => $data,
    ];

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }
}
