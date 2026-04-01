<?php

namespace Drupal\rg_import;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;

/**
 * Service provider for rg_import.
 */
final class RgImportServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    // Drush registers a migrate_prepare_row hook implementation via a container
    // service provider. In some web/cron contexts this ends up being instantiated
    // without DI, causing an ArgumentCountError. We do not need Drush's migrate
    // prepareRow event dispatching for these migrations, so remove it.
    $hook = 'migrate_prepare_row';
    $identifier = 'Drush\\Drupal\\Migrate\\MigrateRunnerHooks:prepareRow';

    if ($container->hasParameter('.hook_data')) {
      $map = $container->getParameter('.hook_data');
      if (isset($map['hook_list'][$hook][$identifier])) {
        unset($map['hook_list'][$hook][$identifier]);
        $container->setParameter('.hook_data', $map);
      }
    }

    if ($container->hasParameter('hook_implementations_map')) {
      $map = $container->getParameter('hook_implementations_map');
      if (isset($map[$hook]['Drush\\Drupal\\Migrate\\MigrateRunnerHooks']['prepareRow'])) {
        unset($map[$hook]['Drush\\Drupal\\Migrate\\MigrateRunnerHooks']['prepareRow']);
        if (empty($map[$hook]['Drush\\Drupal\\Migrate\\MigrateRunnerHooks'])) {
          unset($map[$hook]['Drush\\Drupal\\Migrate\\MigrateRunnerHooks']);
        }
        $container->setParameter('hook_implementations_map', $map);
      }
    }
  }

}

