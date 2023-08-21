<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Node;


use Drupal\Core\Url;
use Drupal\jsonapi\JsonApiResource\Data;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\node\Entity\Node;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\views\Views;

class SplashbackDataBuilder extends DataBuilder
{

  public function __construct(Paragraph $splashback)
  {
    parent::__construct();
    $imageSrc = DataHelper::getImageAbsoluteSrc($splashback->field_image);

    $description = trim(preg_replace('/\s+/', ' ', strip_tags($splashback->field_description->value)));


    if($imageSrc){
      $type = 'image';
    }

    $this->data['image'] = $imageSrc;
    $this->data['description'] = $description ?? null;
    $this->data['type'] = $type ?? null;
  }

}
