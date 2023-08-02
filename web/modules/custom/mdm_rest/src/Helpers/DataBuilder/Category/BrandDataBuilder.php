<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Category;


use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\taxonomy\Entity\Term;

class BrandDataBuilder extends DataBuilder {

  public function __construct(Term $category)
  {
    parent::__construct();

    $brandImage = DataHelper::getImageAbsoluteSrc($category->field_brand_image);
    $logo = DataHelper::getImageAbsoluteSrc($category->field_logo);

    $this->data = [
      'logo' => $logo,
      'brandImage' => $brandImage
    ];
  }

}
