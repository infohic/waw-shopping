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
      $field_value = $block_content->field_slider->getValue();
      $paragraph = Drupal\paragraphs\Entity\Paragraph::load($field_value[0]['target_id']);
      $link = $paragraph->field_video->getString();

      $data[0]['link'] = $link;

      if (str_contains($link, 'youtube')) {
        $data[0]['provider'] = 'youtube';
      } elseif (str_contains($link, 'vimeo')) {
        $data[0]['provider'] = 'vimeo';
      } else {
        $data[0]['provider'] = 'server';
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
