<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Category;


use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\taxonomy\Entity\Term;

class ProductCollectionDataBuilder extends DataBuilder {

  public function __construct(Term $productCollection)
  {
    parent::__construct();

    $imageSrc = DataHelper::getImageAbsoluteSrc($productCollection->field_image_1);

    $this->data = [
      'id' => $productCollection->id(),
      'imageSrc' => $imageSrc ?? null,
      'name' => $productCollection->getName(),
    ];
  }

}
