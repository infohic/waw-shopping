<?php

namespace Drupal\mdm_rest\PaymentApi\Services;

use Drupal;
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\mdm_rest\PaymentApi\DataObject\Payload\Paypal\CreateOrderPayload;
use Drupal\mdm_rest\PaymentApi\DataObject\Payload\Stripe\CreatePaymentIntentPayload;
use Drupal\mdm_rest\PaymentApi\Repository\OrderRepository;
use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;

class PaypalService
{
  protected string $baseUri;
  protected mixed $clientId;
  protected mixed $secret;
  protected Client $guzzle;

  public function __construct()
  {
    $paypalDataConfiguration = PaymentGateway::load('paypal')->getPluginConfiguration();
    $this->clientId = $paypalDataConfiguration['client_id'];
    $this->secret = $paypalDataConfiguration['secret'];

    if($paypalDataConfiguration['mode'] == 'live') {
      $this->baseUri = 'https://api.paypal.com';
    } else if($paypalDataConfiguration['mode'] == 'test'){
      $this->baseUri = 'https://api.sandbox.paypal.com';
    }
    $this->guzzle = new Client([
      'base_uri' => $this->baseUri(),
      'auth' => $this->guzzleAuth(),
      'headers' => $this->guzzleHeaders()
    ]);
  }

  protected function guzzleHeaders(): array
  {
    return [
      'Accept' => 'application/json',
      'Accept-Language' => 'en_US',
    ];
  }

  public function createOrder($payload)
  {
    $orderRepo = new OrderRepository($payload['orderId']);
    $payload = (new CreateOrderPayload($payload, $orderRepo))->getPayload();

    $response = $this->post('/v2/checkout/orders', $payload)->getBody()->getContents();
    /** @var array{id: string} $json */
    $json = json_decode($response, true);

    \Drupal::logger('paypal_test')->notice($response);

    $orderRepo->setPaypalOrderId($json['id']);

    return ['id' => $json['id'], 'urls' => $json['links'], 'accessToken' => $this->getToken()];
  }

  public function captureOrder(string $paypalOrderId): string
  {
    $response = $this->post("/v2/checkout/orders/{$paypalOrderId}/capture", [
      'headers' => [
        'Authorization' => 'Bearer ' . $this->getToken(),
        'Content-Type' => 'application/json',
      ]
    ])->getBody()->getContents();
    /** @var array{status: string} $json */
    $json = json_decode($response, true);
    $orderRepo = new OrderRepository();

    \Drupal::logger('paypal_test')->notice($response);

    if ($json['status'] === 'COMPLETED') {
      $orderRepo->completeOrderPaypal($paypalOrderId);
    }

    return $json['status'];
  }

  public function getToken(): string
  {
    $response = $this->guzzle->request('POST','/v1/oauth2/token', [
      'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
      'body' => 'grant_type=client_credentials',
      'auth' => [
        $this->clientId,
        $this->secret,
        'basic'
      ]
    ])->getBody()->getContents();
    /** @var array{access_token: string} $json */
    $json = json_decode($response, true);
    return $json['access_token'];
  }

  protected function post(string $url, $data): ResponseInterface
  {
//    dd($data);
    return $this->guzzle->request('POST', $url, ['json' => $data,
      'headers' => ['Authorization' => 'Bearer ' . $this->getToken()]
    ]);
  }

  protected function get(string $url, $data): ResponseInterface
  {
    return
      $this->guzzle->request('GET',$url, ['json' => $data,
        'headers' => ['Authorization' => 'Bearer ' . $this->getToken()]
      ]);
  }

  protected function guzzleAuth(): array
  {
    return [];
  }

  protected function baseUri(): string
  {
    return $this->baseUri;
  }
}
