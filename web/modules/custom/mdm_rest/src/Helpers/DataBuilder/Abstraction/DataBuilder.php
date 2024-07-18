<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Abstraction;


use Drupal\commerce_order\Entity\Order;

abstract class DataBuilder {

  protected array|null $data;

  public function __construct(){
    $this->data = null;
  }

  public function getData(): ?array
  {
    return $this->data;
  }

  public static function create(...$arguments): static
  {
    return new static(...$arguments);
  }

}
