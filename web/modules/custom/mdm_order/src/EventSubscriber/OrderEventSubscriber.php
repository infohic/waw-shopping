<?php

namespace Drupal\mdm_order\EventSubscriber;

use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_payment\Entity\PaymentInterface;
use Drupal\Core\Site\Settings;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Drupal\state_machine\Event\WorkflowTransitionEvent;
use Drupal\Core\Entity\EntityTypeManager;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

/**
 * Class OrderEventSubscriber.
 *
 * @package Drupal\mdm_order
 */
class OrderEventSubscriber implements EventSubscriberInterface
{

  /**
   * Drupal\Core\Entity\EntityTypeManager definition.
   *
   * @var \Drupal\Core\Entity\EntityTypeManager
   */
  protected EntityTypeManager $entityTypeManager;

  /**
   * Constructor.
   */
  public function __construct(EntityTypeManager $entity_type_manager)
  {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  static function getSubscribedEvents(): array
  {
    return [
      'commerce_order.place.post_transition' => ['orderCompleteHandler', -100],
      'commerce_order.cancel.post_transition' => ['orderCancelHandler', -100],
    ];
  }

  /**
   * This method is called whenever the commerce_order.place.post_transition event is
   * dispatched.
   *
   * @param WorkflowTransitionEvent $event
   * @throws GuzzleException
   */
  public function orderCompleteHandler(WorkflowTransitionEvent $event)
  {
    /** @var OrderInterface $order */
    $order = $event->getEntity();
    $order_items = $order->getItems();
    $order_payments = \Drupal::service('entity_type.manager')
      ->getStorage('commerce_payment')
      ->loadByProperties(['order_id' => $order->id()]);
    $payment = reset($order_payments);
    $payment_gateway_plugin = PaymentGateway::load($payment->getPaymentGatewayId());
    $payment_label = $payment_gateway_plugin->label();
    $payment_value = $order->get('field_payment')->getString();

    if (empty($payment_value)) {
      $order->set('field_payment', $payment_label);
      $order->save();
    }

    $client = new Client();
    $environment = Settings::get('environment');
    $client_id = Settings::get('api_client_id');
    $client_secret = Settings::get('api_client_key');
    $token_endpoint = Settings::get('api_token_endpoint');
    $api_endpoint = Settings::get('api_stock_endpoint');

    if ($environment == 'live') {
      try {
        // Get an access token using client credentials
        $auth = $client->request('POST', $token_endpoint, [
          'form_params' => [
            'grant_type' => 'client_credentials',
            'client_id' => $client_id,
            'client_secret' => $client_secret,
          ],
        ]);

        $json = json_decode($auth->getBody(), true);
        $access_token = $json['access_token'];
      } catch (RequestException $e) {

      }

      foreach ($order_items as $key => $order_item) {
        $variation = $order_item->getPurchasedEntity();
        $stock_service_manager = \Drupal::service('commerce_stock.service_manager');
        $stock = intval($stock_service_manager->getStockLevel($variation));

        $sku[$key] = $order_item->getPurchasedEntity()->get('sku')->getString();
        $quantity[$key] = $stock;
      }
      $sku = implode(',', $sku);
      $quantity = implode(',', $quantity);

      $headers = [
        'Authorization' => 'Bearer ' . $access_token,
      ];

      $response = $client->request('POST', $api_endpoint, [
        'headers' => $headers,
        'form_params' => [
          'sku' => $sku,
          'quantity' => $quantity,
        ],
      ]);

      if ($response->getStatusCode() === 200) {
        // Handle success
      } else {
        // Handle API error
      }
    }
  }

  /**
   * This method is called whenever the commerce_order.cancel.post_transition event is
   * dispatched.
   *
   * @param WorkflowTransitionEvent $event
   * @throws GuzzleException
   */
  public function orderCancelHandler(WorkflowTransitionEvent $event)
  {
    /** @var OrderInterface $order */
    $order = $event->getEntity();
    $order_items = $order->getItems();

    $client = new Client();
    $environment = Settings::get('environment');
    $client_id = Settings::get('api_client_id');
    $client_secret = Settings::get('api_client_key');
    $token_endpoint = Settings::get('api_token_endpoint');
    $api_endpoint = Settings::get('api_stock_endpoint');

    if ($environment == 'live') {
      try {
        // Get an access token using client credentials
        $auth = $client->request('POST', $token_endpoint, [
          'form_params' => [
            'grant_type' => 'client_credentials',
            'client_id' => $client_id,
            'client_secret' => $client_secret,
          ],
        ]);

        $json = json_decode($auth->getBody(), true);
        $access_token = $json['access_token'];
      } catch (RequestException $e) {

      }

      foreach ($order_items as $key => $order_item) {
        $variation = $order_item->getPurchasedEntity();
        $stock_service_manager = \Drupal::service('commerce_stock.service_manager');
        $stock = intval($stock_service_manager->getStockLevel($variation));

        $sku[$key] = $order_item->getPurchasedEntity()->get('sku')->getString();
        $quantity[$key] = $stock;
      }
      $sku = implode(',', $sku);
      $quantity = implode(',', $quantity);

      $headers = [
        'Authorization' => 'Bearer ' . $access_token,
      ];

      $response = $client->request('POST', $api_endpoint, [
        'headers' => $headers,
        'form_params' => [
          'sku' => $sku,
          'quantity' => $quantity,
        ],
      ]);

      if ($response->getStatusCode() === 200) {
        // Handle success
      } else {
        // Handle API error
      }
    }
  }
}
