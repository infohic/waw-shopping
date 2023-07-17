<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Abstraction;


use Drupal\commerce_order\Entity\Order;

abstract class DataBuilder {

  protected array|null $data;

  public function __construct(){
    $this->data = [];
  }

  public function getData(){
    return $this->data;
  }

  public static function create(...$arguments){
    return new static(...$arguments);
  }

}
