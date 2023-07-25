<?php

namespace Drupal\mdm_rest\PaymentApi\Services;

use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\mdm_rest\PaymentApi\DataObject\Payload\Stripe\CreatePaymentIntentPayload;
use Drupal\mdm_rest\PaymentApi\Repository\OrderRepository;
use GuzzleHttp\Client;

class StripeService
{
  protected string $publishableKey;
  protected string $secret;
  protected Client $client;

  public function __construct()
  {
    $paymentGateway = PaymentGateway::load('stripe');
    $this->secret = $paymentGateway->getPluginConfiguration()['secret_key'];
    $this->publishableKey = $paymentGateway->getPluginConfiguration()['publishable_key'];
    $headers = [
      'Authorization' => 'Bearer ' . $this->secret,
      'Content-Type' => 'application/x-www-form-urlencoded',
    ];

    $this->client = new Client([
      'base_uri' => 'https://api.stripe.com',
      'headers' => $headers,
    ]);
  }

  public function createPaymentIntent($payload)
  {
    $orderRepo = new OrderRepository($payload['orderId']);
    $payload = (new CreatePaymentIntentPayload($payload, $orderRepo))->getPayload();

    $response = $this->client->request('POST', '/v1/payment_intents', [
      'form_params' => $payload
    ]);
    $body = json_decode($response->getBody()->getContents(), TRUE);

    if ($body['id']) {
      $orderRepo->setPaymentIntentId($body['id']);
    }

    return $body;
  }

  public function completePaymentIntent($payload)
  {
    $paymentIntentId = $payload['paymentIntentId'];
    $response = $this->client->request('GET', "/v1/payment_intents/$paymentIntentId");
    $body = json_decode($response->getBody()->getContents(), TRUE);


    if ($body['status'] == 'requires_capture') {
      $response = $this->client->request('POST', "/v1/payment_intents/$paymentIntentId/capture");
      $body = json_decode($response->getBody()->getContents(), TRUE);
    }
    if ($body['status'] == 'succeeded') {
      $orderRepo = new OrderRepository();
      $orderRepo->completeOrderStripe($paymentIntentId, $body['latest_charge']);
    }

    return $body;
  }

  public function listAllWebhooks()
  {
    $response = $this->client->request('GET', "/v1/webhook_endpoints");
    return json_decode($response->getBody()->getContents(), TRUE);
  }

  public function createWebhook($payload)
  {
    $response = $this->client->request('POST', "/v1/webhook_endpoints", [
      'form_params' => $payload
    ]);
    return json_decode($response->getBody()->getContents(), TRUE);
  }

  public function catchWebhook($webhookContent)
  {
    if ($webhookContent['type'] == 'payment_intent.requires_action') {
      if ($webhookContent['data']['object']['object'] == 'payment_intent') {
        $payload['paymentIntentId'] = $webhookContent['data']['object']['id'];
        $this->completePaymentIntent($payload);
      }
    }
  }

  public function createToken($payload)
  {
    $response = $this->client->request('POST', '/v1/tokens', [
      'form_params' => $payload
    ]);
    $body = $response->getBody()->getContents();
    return json_decode($body, true);
  }

  public function createPaymentMethod($payload)
  {
    $response = $this->client->request('POST', '/v1/payment_methods', [
      'form_params' => $payload
    ]);
    $body = $response->getBody()->getContents();
    return json_decode($body, true);
  }

}
