<?php
use Drupal\migrate\MigrateMessage;
use Drupal\migrate\Plugin\MigrationInterface;
use Drupal\migrate_tools\MigrateExecutable;

/**
 * Batch execution.
 *
 * @param array $migrations
 *   An array of migration IDs.
 * @param array $context
 *   An array of contextual key/value information for the batch process.
 */
function _awesome_batch(array $migrations, array &$context)
{

  $batch_size = 1;

  if (empty($migrations)) {
    \Drupal::messenger()->addError(t('No migrations found.'));
    return;
  }

  if (empty($context['sandbox'])) {
    $context['sandbox']['progress'] = 0;
    $context['sandbox']['max'] = count($migrations);
  }

  for ($i = $context['sandbox']['progress']; $i < $context['sandbox']['max']; $i++) {
    $migration_id = $migrations[$i];
    $migration = \Drupal::service('plugin.manager.migration')->createInstance($migration_id);

    if ($migration->getStatus() != MigrationInterface::STATUS_IDLE) {
      $migration->setStatus(MigrationInterface::STATUS_IDLE);
    }

    if (strpos($migration_id, 'sku') || strpos($migration_id, 'page')) {
      $migration->setTrackLastImported(TRUE);
      $migration->getIdMap()->prepareUpdate();
    }

    processInBatches($migration, $batch_size, $migration_id);

    $context['sandbox']['progress'] = $i + 1;

    $context['message'] = t(
      'Processed @current of @total migrations.',
      ['@current' => $context['sandbox']['progress'], '@total' => $context['sandbox']['max']]
    );

    // Update progress.
    $context['finished'] = $context['sandbox']['progress'] / $context['sandbox']['max'];
  }
}

/**
 * Process data in smaller batches using custom query batching.
 *
 * @param \Drupal\migrate\Plugin\MigrationInterface $migration
 *   The migration instance.
 * @param int $batch_size
 *   The batch size for query batching.
 * @param string $migration_id
 *   The ID of the migration for tracking statistics.
 */
function processInBatches(MigrationInterface $migration, $batch_size, $migration_id) {
  $sourcePlugin = $migration->getSourcePlugin();
  $executable = new MigrateExecutable($migration, new MigrateMessage());

  $sourcePlugin->rewind();

  while ($sourcePlugin->valid()) {
    $batch = [];

    for ($i = 0; $i < $batch_size && $sourcePlugin->valid(); $i++) {
      $batch[] = $sourcePlugin->current();
      $sourcePlugin->next();
    }

    foreach ($batch as $row) {
      // Process each row.
      // ...
    }

    $executable->import();

    $created = (string) $executable->getCreatedCount();
    $updated = (string) $executable->getUpdatedCount();
    $ignored = (string) $executable->getIgnoredCount();

    $message = t(
      '@migration_id : created - @created, updated - @updated, ignored - @ignored',
      [
        '@migration_id' => $migration_id,
        '@created' => $created,
        '@updated' => $updated,
        '@ignored' => $ignored,
      ]
    );

    \Drupal::messenger()->addMessage($message);
  }
}

