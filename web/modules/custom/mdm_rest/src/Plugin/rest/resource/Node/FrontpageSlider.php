<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Node;

use Drupal;
use Drupal\node\Entity\Node;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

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

   foreach ($slider as $key => $slide) {
     $paragraph = Drupal\paragraphs\Entity\Paragraph::load($slide['target_id']);

     if (!empty($paragraph->get('field_image')->entity)) {
       $data[$key]['image'] = Drupal::service('file_url_generator')->generateAbsoluteString($paragraph->get('field_image')->entity->getFileUri());
     } else {
       $data[$key]['image'] = null;
     }

     $link = $paragraph->field_video->getString();
     if (!empty($link)) {
       $data[$key]['video'] = $link;
     } else {
       $data[$key]['video'] = null;
     }

     if (str_contains($link, 'youtube')) {
       $data[$key]['provider'] = 'youtube';
     } elseif (str_contains($link, 'vimeo')) {
       $data[$key]['provider'] = 'vimeo';
     } elseif (empty($link)) {
       $data[$key]['provider'] = null;
     } else {
       $data[$key]['provider'] = 'server';
     }

     $data[$key]['link'] = $paragraph->field_slide_link->uri;

     // Mobile link info
     $data[$key]['showOnMobile'] = (bool) $paragraph->field_show_on_mobile->getString();
     $url_components = parse_url($data[$key]['link']);
     parse_str($url_components['query'], $params);
     if ($params['v']) {
       $data[$key]['linkType'] = 'product';
       $data[$key]['linkId'] = Drupal\commerce_product\Entity\ProductVariation::load($params['v'])->getProductId();
     } elseif (str_contains($url_components['path'], 'category')) {
       $data[$key]['linkType'] = 'category';
       $data[$key]['linkId'] = preg_replace('/[^0-9]/', '', $url_components['path']);
     } elseif (str_contains($url_components['path'], 'collection')) {
       $data[$key]['linkType'] = 'collection';
       $data[$key]['linkId'] = preg_replace('/[^0-9]/', '', $url_components['path']);
     }
   }

   $response = [
      'status' => 200,
      'type' => 'Frontpage slider',
      'message' => t('Success'),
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
