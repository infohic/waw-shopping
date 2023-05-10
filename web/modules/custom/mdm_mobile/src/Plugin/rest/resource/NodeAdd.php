<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Drupal\block\Entity\Block;

/**
 *
 *
 * @RestResource(
 *   id = "node_add",
 *   label = @Translation("Node add"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/nodeadd"
 *   }
 * )
 */
class NodeAdd extends ResourceBase
{

  /**
   * Responds to POST requests.
   */
  public function post($data): ResourceResponse
  {
    $data1 = ['message' => 'Hello, You have created  article: '.$data["title"]];

    //=====programatically create node
    $node = Node::create(['type' => 'page']);
    $node->uid = 999;
    $node->promote = 0;
    $node->sticky = 0;
    $node->title=  $data["title"];
    $node->body = $data["body"];

    $node->save();
    $nid = $node->id();
    //=====programatically create node

    $response = new ResourceResponse($data1, 200);
    // In order to generate fresh result every time (without clearing
    // the cache), you need to invalidate the cache.
    $response->addCacheableDependency($data1);
    return $response;
  }

}
