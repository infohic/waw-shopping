<?php

namespace Drupal\mdm_rest\Controller;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\Renderer;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class MobileHomeController
 * @package Drupal\mdm_rest\Controller
 */
class PaypalPaymentController extends ControllerBase
{

  public function paypalPaymentPage($order_id)
  {
    $order = Order::load($order_id);

    if($order->state->value == 'completed' || $order == null){
      $order_id = null;
    }

    $paypalDataConfiguration = PaymentGateway::load('paypal')->getPluginConfiguration();
    $clientId = $paypalDataConfiguration['client_id'];

    $theme = [
      '#theme' => 'paypal_payment_page',
      '#orderId' => $order_id,
      '#clientId' => $clientId,
    ];
    /** @var Renderer $render */
    $render = \Drupal::service('renderer');

    return new Response($render->render($theme));
  }

}
