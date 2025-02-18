<?php
namespace Drupal\custom_search_autocomplete\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\search_api_autocomplete\SearchInterface;
use Drupal\search_api_autocomplete\Controller\AutocompleteController as BaseAutocompleteController;
use Drupal\search_api_autocomplete\Exception\SearchApiAutocompleteException;
use Drupal\search_api_autocomplete\Error;
use GuzzleHttp\Client;
use Drupal\file\Entity\File;
use Drupal\Core\Database\Database;

class CustomAutocompleteController extends BaseAutocompleteController {

  public function autocomplete(SearchInterface $search_api_autocomplete_search, Request $request) {
    $matches = [];
    $search = $search_api_autocomplete_search;

    if (!$search->status() || !$search->hasValidIndex()) {
      return new JsonResponse($matches);
    }

    try {
      $keys = trim($request->query->get('q'));
      if ($keys === '') {
        return new JsonResponse($matches);
      }

      $matches = $this->getSolrResults($keys);

      // ðŸ”¥ **Fallback: If Solr fails, fetch from Drupal DB**
      if (empty($matches)) {
        $variation_storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
        $matches = $this->getMatchingProducts($variation_storage, $keys);
      }

      // **Final Else Condition: If No Matches Found**
      if (empty($matches)) {
        $matches[] = [
          'value' => $keys,
          'label' => "<div class='search-api-autocomplete-suggestion'>
                        <span class='autocomplete-suggestion-label'>No matching products found for: {$keys}</span>
                    </div>",
          'image' => NULL,
        ];
      }

    } catch (\Exception $e) {
      \Drupal::logger('custom_search_autocomplete')->error($e->getMessage());
      return new JsonResponse(['error' => 'Failed to fetch data'], 500);
    }

    return new JsonResponse($matches);
  }

  /**
   * ðŸ”¥ Fetch results from Solr.
   */
  private function getSolrResults($keys) {
    $matches = [];
    try {
      $client = new Client([
        'base_uri' => 'http://5.79.70.191:8983/solr/stage_waw_shopping/', // Base URI for reuse
        'timeout' => 2.0, // Set timeout for performance
      ]);

      $solrResponse = $client->get('select', [
        'headers' => [
          'Authorization' => 'Basic ' . base64_encode('waw:Hic@2025'),
        ],
        'query' => [
          'q' => $keys, // Search term
          'defType' => 'edismax', // Use edismax for better query handling
          'qf' => 'tm_X3b_en_title^10 tm_X3b_en_sku^5 tm_X3b_en_shodes^3', // Field boosting
          'pf' => 'tm_X3b_en_title^20', // Boost exact matches for title
          'fq' => 'bs_status_variation:true', // Filter query for active variations
          'fl' => 'tm_X3b_en_product_title,tm_X3b_en_sku,tm_X3b_en_shodes,sm_field_image,ss_search_api_id', // Select necessary fields
          'wt' => 'json',
          'rows' => 10, // Limit results
        ],
        'http_errors' => false, // Prevent exceptions on 4xx/5xx responses
      ]);

      $solrData = json_decode($solrResponse->getBody()->getContents(), true);
      \Drupal::logger('solrData')->info($solrData);

      if (!empty($solrData['response']['docs'])) {
        foreach ($solrData['response']['docs'] as $doc) {
          $product_title = $doc['tm_X3b_en_product_title'] ?? '';
          $sku = $doc['tm_X3b_en_sku'] ?? '';
          $shodes = $doc['tm_X3b_en_shodes'] ?? ''; // Fetch Shodes

          if (is_array($product_title)) {
            $product_title = implode(' ', $product_title);
          }

          $image_id = $doc['sm_field_image'] ?? '';
          if (is_array($image_id)) {
            $image_id = reset($image_id);
          }

          $image_url = '';
          if (!empty($image_id)) {
            $file = File::load($image_id);
            if ($file) {
              $image_url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
            }
          }

          $product_url = '';
          if (!empty($doc['ss_search_api_id'])) {
            $product_id = str_replace(['entity:commerce_product/', ':en'], '', $doc['ss_search_api_id']);
            $product = \Drupal\commerce_product\Entity\Product::load($product_id);
            if ($product) {
              $product_url = $product->toUrl('canonical', ['absolute' => TRUE])->toString();
            }
          }

          $matches[] = [
            'value' => $product_title . " (SKU: $sku, Shodes: $shodes)", // Display SKU & Shodes for debugging
            'url' => $product_url,
            'label' => "<div class='search-api-autocomplete-suggestion'>
                        <div class='autocomplete-suggestion-item'>
                            <img src='{$image_url}' alt='{$product_title}' class='product-image' />
                            <span class='autocomplete-suggestion-label'>{$product_title}</span>
                        </div>
                    </div>",
            'image' => $image_url,
          ];
        }
      }
    } catch (\Exception $e) {
      \Drupal::logger('custom_search_autocomplete')->warning("Solr failed: " . $e->getMessage());
    }

    return $matches;
  }

  /**
   * ðŸ”¥ Get matching products from Drupal DB when Solr fails.
   */
  private function getMatchingProducts($variation_storage, $keys) {
    // Define an empty array to store results
    $matches = [];

    // Step 1: Try exact match on Product title
    try {
      $exact_match = $variation_storage->getQuery()
        ->condition('title', $keys, '=') // Search by exact title match
        ->range(0, 10) // Limiting to 10 results
        ->accessCheck(FALSE) // Skip access check
        ->execute();

      // Step 2: If no exact match, try partial matches by title
      $partial_match = [];
      if (empty($exact_match)) {
        $partial_match = $variation_storage->getQuery()
          ->condition('title', '%' . $keys . '%', 'LIKE') // Partial match on title
          ->range(0, 10)
          ->accessCheck(FALSE)
          ->execute();
      }

      // Merge exact and partial matches
      $product_variations = array_merge($exact_match, $partial_match);

      if (!empty($product_variations)) {
        // Process each product variation
        foreach ($product_variations as $variation_id) {
          $variation = \Drupal\commerce_product\Entity\ProductVariation::load($variation_id);

          if ($variation) {
            $product = $variation->getProduct();
            if ($product) {
              $product_title = $product->label();
              $image_url = NULL;
              $product_url = NULL;

              // Get Image URL if available
              if ($variation->hasField('field_image') && !$variation->get('field_image')->isEmpty()) {
                $image_file = $variation->get('field_image')->entity;
                if ($image_file) {
                  $image_url = \Drupal::service('file_url_generator')->generateAbsoluteString($image_file->getFileUri());
                }
              }

              // Generate Product URL
              $product_url = $product->toUrl('canonical', ['absolute' => TRUE])->toString();

              // Add result to matches
              $matches[] = [
                'value' => $product_title,
                'url' => $product_url,
                'label' => "<div class='search-api-autocomplete-suggestion'>
                                <div class='autocomplete-suggestion-item'>
                                    <img src='{$image_url}' alt='{$product_title}' class='product-image' />
                                    <span class='autocomplete-suggestion-label'>{$product_title}</span>
                                </div>
                            </div>",
                'image' => $image_url,
              ];
            }
          }
        }
      }
    } catch (\Exception $e) {
      \Drupal::logger('custom_search_autocomplete')->error('Database query failed: ' . $e->getMessage());
    }

    return $matches;
  }

}
