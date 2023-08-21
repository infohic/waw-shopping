<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Node;

use Drupal\mdm_rest\Helpers\DataBuilder\Node\SplashbackDataBuilder;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a frontpage featured products block.
 *
 * @RestResource(
 *   id = "splashbacks_frontpage",
 *   label = @Translation("Splashbacks on front page"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/splashbacks-frontpage"
 *   }
 * )
 */
class HomepageSplashbacks extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $data = [];

    $node = Node::load(1);
    $splashbacks = $node->field_splashbacks->getValue();

    foreach ($splashbacks as $splashback) {
      $paragraph = Paragraph::load($splashback['target_id']);
      $data[] = SplashbackDataBuilder::create($paragraph)->getData();
    }

    return new JsonResponse([
      'status' => 200,
      'type' => 'Splashbacks',
      'message' => t('Success'),
      'data' => $data,
    ], 200);
  }
}
