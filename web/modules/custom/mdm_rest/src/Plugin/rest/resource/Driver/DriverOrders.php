<?php

namespace Drupal\mdm_rest\Plugin\rest\resource\Driver;

use Drupal\commerce_order\Entity\Order;
use Drupal\Core\Database\Database;
use Drupal\mdm_rest\Helpers\DataBuilder\Order\OrderForDriverBuilder;
use Drupal\rest\Plugin\ResourceBase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a resource to get articles.
 *
 * @RestResource(
 *   id = "Driver-orders",
 *   label = @Translation("Driver orders"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/driver-orders"
 *   }
 * )
 */
class DriverOrders extends ResourceBase
{

  /**
   * Responds to GET requests.
   *
   * Returns a list of bundles for specified entity.
   *
   * @return JsonResponse Throws exception expected.
   * Throws exception expected.
   */
  public function get(): JsonResponse
  {
    $connection = Database::getConnection();

    // Completed orders
    $query = $connection->select('commerce_order', 'o');
    $query
      ->fields('o', ['order_id'])
      ->where("o.state = 'processed'");

    $results = $query->execute()->fetchAll();

    $data = [];

    $options = ['items' => false];
    foreach ($results as $result){
      $order = Order::load($result->order_id);
      $data[] = OrderForDriverBuilder::create($order, $options)->getData();
    }


    $response = [
      'status' => 200,
      'type' => 'Driver orders list',
      'message' => t('Success'),
      'data' => $data
    ];
    return new JsonResponse($response, 200);
  }
}
