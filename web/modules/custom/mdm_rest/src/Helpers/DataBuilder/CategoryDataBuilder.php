<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\taxonomy\Entity\Term;

class CategoryDataBuilder extends DataBuilder {

  public function __construct(Term $category)
  {
    parent::__construct();

    $this->data = [
      'id' => $category->id(),
      'name' => $category->getName(),
    ];
  }

}
