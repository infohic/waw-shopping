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
 *   id = "terms",
 *   label = @Translation("Terms conditions"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/terms"
 *   }
 * )
 */
class Terms extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $nodeId = Url::fromUri('internal:/terms')->getRouteParameters()['node'];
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
      'type' => 'Terms',
      'data' => $data,
    ];
    return (new ResourceResponse($response, 200))->addCacheableDependency($build);
  }

}
