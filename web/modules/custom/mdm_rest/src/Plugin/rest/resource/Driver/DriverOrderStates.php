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
 *   id = "Driver-order-states",
 *   label = @Translation("Driver order states"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/driver-order-states"
 *   }
 * )
 */
class DriverOrderStates extends ResourceBase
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
    /** @TODO dynamic states, colors, text */
    $response = [
      'status' => 200,
      'type' => 'Order shipment states',
      'message' => t('Success'),
      'data' => [
        [
          'state' => 'draft',
          'text' => 'The order is still in the cart.',
          'color' => '#F5F5DC'
        ],
        [
          'state' => 'pending',
          'text' => 'The order is waiting for admin action.',
          'color' => '#ffd966'
        ],
        [
          'state' => 'processed',
          'text' => 'The order is being prepared.',
          'color' => '#0490C9'
        ],
        [
          'state' => 'completed',
          'text' => 'The order will be delivered in 3 days.',
          'color' => '#71AC49'
        ],
        [
          'state' => 'by_octopus',
          'text' => 'The order has been delivered by octopus.',
          'color' => '#228B22'
        ],
        [
          'state' => 'canceled',
          'color' => '#009a00'
        ]
      ],
    ];
    return new JsonResponse($response, 200);
  }
}
