<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;


use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\node\Entity\Node;

class HomepageGalleryDataBuilder extends DataBuilder {

  public function __construct(Node $node)
  {
    parent::__construct();
    $fileGenerator = \Drupal::service('file_url_generator');
    if($node->field_image->entity) {
      $imageSrc = $fileGenerator->generateAbsoluteString($node->field_image->entity->uri->value);
    }
    if($node->field_gallery_link->uri) {
      $galleryLink = $node->field_gallery_link->uri;
    }

    $route = Url::fromUri($galleryLink);

    dump($route, $galleryLink);


    $this->data = [
      'link' => $galleryLink ?? null,
      'image' => $imageSrc ?? null
    ];
  }

}
