<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\file\Entity\File;
use Drupal\jsonapi\JsonApiResource\Data;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;

class PaymentGatewayDataBuilder extends DataBuilder {

  public function __construct(PaymentGateway $paymentGateway)
  {
    parent::__construct();
    $configuration = $paymentGateway->getPluginConfiguration();
    $file = File::load(reset($configuration['payment_gateway_image']));
    if($file) {
      $file_uri = $file->getFileUri();
      $image_src = DataHelper::getImageAbsoluteSrc($file_uri);
    }

    $this->data = [
      'id' => $paymentGateway->id(),
      'label' => $paymentGateway->label(),
      'image' => $image_src ?? null
    ];
  }

}
