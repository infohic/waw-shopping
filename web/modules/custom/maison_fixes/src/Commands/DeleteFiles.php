<?php

namespace Drupal\maison_fixes\Commands;

use Drush\Commands\DrushCommands;
use Drupal\Core\Database\Database;

class DeleteFiles extends DrushCommands {

  /**
   * Deletes unused files in batches.
   *
   * @command maison-fixes:delete-unused-files
   * @description Deletes rows from file_managed where fid does not exist in file_usage.
   * @aliases mfd-delete-unused-files
   */
  public function deleteUnusedFiles() {
    $batch_size = 10000;
    $deleted_rows = 1;

    while ($deleted_rows > 0) {
      $database = Database::getConnection();

      // Select a batch of fids that are not in file_usage.
      $fids_to_delete = $database->select('file_managed', 'fm')
        ->fields('fm', ['fid'])
        ->condition('fid', $database->select('file_usage', 'fu')
          ->fields('fu', ['fid'])
          ->execute()
          ->fetchCol(), 'NOT IN')
        ->range(0, $batch_size)
        ->execute()
        ->fetchCol();

      if (!empty($fids_to_delete)) {
        // Delete the selected fids from file_managed.
        $deleted_rows = $database->delete('file_managed')
          ->condition('fid', $fids_to_delete, 'IN')
          ->execute();

        $this->output()->writeln("Deleted $deleted_rows rows");

        // Sleep to prevent server overload.
        usleep(500000); // 0.5 second
      } else {
        $deleted_rows = 0;
      }
    }

    $this->output()->writeln("Batch deletion completed.");
  }
}
