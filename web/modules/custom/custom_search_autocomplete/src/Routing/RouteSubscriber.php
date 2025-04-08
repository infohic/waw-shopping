<?php

namespace Drupal\custom_search_autocomplete\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

class RouteSubscriber extends RouteSubscriberBase {
  protected function alterRoutes(RouteCollection $collection) {
    // Check if the route exists.
    if ($route = $collection->get('search_api_autocomplete.autocomplete')) {
      // Override the controller with your custom controller.
      $route->setDefault('_controller', '\Drupal\custom_search_autocomplete\Controller\CustomAutocompleteController::autocomplete');
    }
  }
}
