<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Category;

use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\taxonomy\Entity\Term;

class CategoryDataBuilder extends DataBuilder {

  public function __construct(?Term $category)
  {
    parent::__construct();

    if ($category !== null) {
      $this->data = [
        'id' => $category->id(),
        'name' => $category->getName(),
        'image' => DataHelper::getImageAbsoluteSrc($category->field_image),
      ];
    } else {

    }
  }
}
