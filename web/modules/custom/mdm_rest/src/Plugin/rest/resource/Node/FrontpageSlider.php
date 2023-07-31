<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Node;

use Drupal;
use Drupal\mdm_rest\Helpers\DataBuilder\Node\SliderDataBuilder;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a frontpage slider resource.
 *
 * @RestResource(
 *   id = "frontpage_slider_resource",
 *   label = @Translation("Frontpage slider"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/front-slider"
 *   }
 * )
 */
class FrontpageSlider extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $data = [];

    $node = Node::load(1);
    $slider = $node->field_slider->getValue();

    foreach ($slider as $slide) {
      $paragraph = Paragraph::load($slide['target_id']);
      $data[] = SliderDataBuilder::create($paragraph)->getData();
    }

    return new JsonResponse([
      'status' => 200,
      'type' => 'Frontpage slider',
      'message' => t('Success'),
      'data' => $data,
    ], 200);
  }
}
