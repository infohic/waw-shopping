<?php

namespace Drupal\mdm_shop\Plugin\facets\processor;

use Drupal\facets\Processor\BuildProcessorInterface;
use Drupal\facets\Processor\ProcessorPluginBase;
use Drupal\facets\FacetInterface;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides a processor that filters Facet results to show only the selected parent term and its children.
 *
 * @FacetsProcessor(
 *   id = "show_selected_parent_only_processor",
 *   label = @Translation("Show Selected Parent Only"),
 *   description = @Translation("Filters Facet results to show only the selected parent term and its children."),
 *   stages = {
 *     "build" = 10
 *   }
 * )
 */
class ShowSelectedParentOnlyProcessor extends ProcessorPluginBase implements BuildProcessorInterface {

  /**
   * {@inheritdoc}
   */
  public function build(FacetInterface $facet, array $results) {
    $filtered_results = [];
    $active_parent = NULL;

    // Check if there is an active (selected) term.
    foreach ($results as $key => $result) {
      if ($result->isActive()) {
        // Load the active term entity.
        $active_parent = Term::load($result->getRawValue());
        if ($active_parent) {
          // Preserve the active filter's original result.
          $filtered_results[$key] = $result;
        }
        break;
      }
    }

    // If there's an active term, process its children and include the active term itself.
    if ($active_parent) {
      // Load children of the active parent term.
      $children = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadChildren($active_parent->id());

      // Include each child term in the results if it exists in the current Facet results.
      foreach ($children as $child) {
        foreach ($results as $key => $result) {
          if ($result->getRawValue() == $child->id()) {
            // Add child result from the original results to preserve its properties.
            $filtered_results[$key] = $result;
          }
        }
      }
    } else {
      // If no term is selected, show all available terms.
      $filtered_results = $results;
    }

    return $filtered_results;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function getConfiguration() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration) {
    // No configuration needed for this processor.
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    return [];
  }
}
