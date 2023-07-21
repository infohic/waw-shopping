<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Node;

use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a resource to get slider nodes.
 *
 * @RestResource(
 *   id = "privacy_policy",
 *   label = @Translation("Privacy policy"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/privacy-policy"
 *   }
 * )
 */
class PrivacyPolicy extends ResourceBase
{

  public function get()
  {
    $nodeId = Url::fromUri('internal:/privacy-policy')->getRouteParameters()['node'];
    $node = Node::load($nodeId);

    $data = [
      'body' => $node->body->value
    ];

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];
    $response = [
      'status' => true,
      'message' => t('Success'),
      'type' => 'Privacy policy',
      'data' => $data,
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }

}
