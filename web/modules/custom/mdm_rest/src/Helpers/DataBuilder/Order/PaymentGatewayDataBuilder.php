<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\file\Entity\File;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class PaymentGatewayDataBuilder extends DataBuilder {

  public function __construct(PaymentGateway $paymentGateway)
  {
    parent::__construct();
    $file_generator = \Drupal::service('file_url_generator');

    $configuration = $paymentGateway->getPluginConfiguration();
    $file = File::load(reset($configuration['payment_gateway_image']));
    if($file) {
      $file_uri = $file->getFileUri();
      $image_src = $file_generator->generateAbsoluteString($file_uri);
    }

    $this->data = [
      'id' => $paymentGateway->id(),
      'label' => $paymentGateway->label(),
      'image' => $image_src ?? null
    ];
  }

}
