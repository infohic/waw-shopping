<?php

namespace Drupal\mdm_mobile\Plugin\rest\resource;

use Drupal;
use Drupal\block\Entity\Block;
use Drupal\commerce_price\Entity\Currency;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;

/**
 * Provides a frontpage video resource.
 *
 * @RestResource(
 *   id = "front_video_resource",
 *   label = @Translation("Frontpage video resource"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/front-video"
 *   }
 * )
 */
class FrontVideo extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
   $data = [];
   $block = Block::load('homepagevideo');
   $uuid = $block->getPlugin()->getDerivativeId();
   $block_content = \Drupal::service('entity.repository')->loadEntityByUuid('block_content', $uuid);
   if ($block_content) {
     $slider = $block_content->field_slider->getValue();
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
     }
   }

   $response = [
      'status' => 200,
      'type' => 'Frontpage Video',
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
