<?php

namespace Drupal\waw_build_box\Controller;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

class BuildBoxController extends ControllerBase {

  public function __construct(ConfigFactoryInterface $configFactory) {
    $this->configFactory = $configFactory;
  }

  public static function create(ContainerInterface $container): self {
    return new static($container->get('config.factory'));
  }

  public function page(): array {
    $config = $this->configFactory->get('waw_build_box.settings');
    return [
      '#theme' => 'waw_build_box_page',
      '#attached' => [
        'library' => ['waw_build_box/build_box'],
        'drupalSettings' => [
          'wawBuildBox' => [
            'catalogEndpoint' => '/api/waw-build-box/catalog',
            'submitEndpoint' => '/api/waw-build-box/submit',
            'currency' => $config->get('currency') ?: '$',
            'deliveryFee' => (float) ($config->get('delivery_fee') ?: 8),
            'deliveryLeadDays' => (int) ($config->get('delivery_lead_days') ?? 1),
            'deliverySlots' => $config->get('delivery_slots') ?: ['10AM â 1PM', '1PM â 4PM', '4PM â 6PM', '6PM â 9PM'],
          ],
        ],
      ],
    ];
  }

}
