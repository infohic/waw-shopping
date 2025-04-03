<?php
namespace Drupal\custom_search_autocomplete\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\search_api_autocomplete\SearchInterface;
use Drupal\search_api_autocomplete\Controller\AutocompleteController as BaseAutocompleteController;
use GuzzleHttp\Client;
use Drupal\Core\Site\Settings;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;

class CustomAutocompleteController extends BaseAutocompleteController {
  protected $entityTypeManager;
  protected $fileUrlGenerator;
  protected $httpClient;
  protected $configFactory;
  protected $database;

  public function __construct(EntityTypeManagerInterface $entityTypeManager, FileUrlGeneratorInterface $fileUrlGenerator,
   Client $httpClient,ConfigFactoryInterface $configFactory,
   Connection $database) {
   $this->entityTypeManager = $entityTypeManager;
   $this->fileUrlGenerator = $fileUrlGenerator;
   $this->httpClient = $httpClient;
   $this->configFactory = $configFactory;
   $this->database = $database;
   
 }

 public static function create(ContainerInterface $container) {
   return new static(
     $container->get('entity_type.manager'),
     $container->get('file_url_generator'),
     $container->get('http_client'),
     $container->get('config.factory'),
     $container->get('database'),
   );
 }

 public function autocomplete(SearchInterface $search_api_autocomplete_search, Request $request) {
  $matches = [];
  $search = $search_api_autocomplete_search;

  if (!$search->status() || !$search->hasValidIndex()) {
    return new JsonResponse($matches);
  }

  try {
    $keys = trim($request->query->get('q'));
    if (empty($keys)) {
      return new JsonResponse($matches);
    }

        //*Try fetching data from Solr*
    $variation_storage = $this->entityTypeManager->getStorage('commerce_product_variation');
    $matches = $this->getMatchingProducts($variation_storage, $keys);
    
        // *Fallback: If Solr fails, fetch from Drupal DB*
    if (empty($matches)) {
      $matches = $this->getSolrResults($keys);
    }

        // *Final Else Condition: If No Matches Found*
    if (empty($matches)) {
      $matches[] = [
        'value' => '',
        'label' => "
        <div class='autocomplete-no-results'>
        <span class='no-results-text'>No matching products found for: <strong>" . htmlspecialchars($keys, ENT_QUOTES, 'UTF-8') . "</strong></span>
        </div>
        ",
        'image' => NULL,
      ];
    }
  } catch (\Exception $e) {
    return new JsonResponse(['error' => 'Failed to fetch data'], 500);
  }

  return new JsonResponse($matches);
}

    /**
     * ðŸ”¥ Get matching products from Drupal DB when Solr fails.
     */
    private function getMatchingProducts($variation_storage, $keys) {
      $matches = [];

      try {
        $keys = trim($keys);
        $lower_keys = mb_strtolower($keys); // Normalize input

        // Step 1: Find Parent Products Matching the Title
        $query = $this->entityTypeManager->getStorage('commerce_product')->getQuery()
        ->condition('title', '%' . $this->database->escapeLike($keys) . '%', 'LIKE')
            ->condition('status', 1, '=') // Ensure only published products
            ->range(0, 10)
            ->accessCheck(FALSE);

            $product_ids = $query->execute();

        // Step 2: If no title match, search by SKU (from variations)
            if (empty($product_ids)) {
              $query = $variation_storage->getQuery()
              ->condition('sku', '%' . $this->database->escapeLike($keys) . '%', 'LIKE')
                ->condition('product_id.entity.status', 1, '=') // Only published products
                ->range(0, 10)
                ->accessCheck(FALSE);

                $variation_ids = $query->execute();
                if (!empty($variation_ids)) {
                  $variations = \Drupal\commerce_product\Entity\ProductVariation::loadMultiple($variation_ids);
                  foreach ($variations as $variation) {
                    $product = $variation->getProduct();
                    if ($product) {
                      $product_ids[$product->id()] = $product->id();
                    }
                  }
                }
              }

        // Step 3: Load Products and Generate Matches
              if (!empty($product_ids)) {
                $products = \Drupal\commerce_product\Entity\Product::loadMultiple($product_ids);

                foreach ($products as $product) {
                  if ($product) {
                    $product_title = $product->label();
                    $product_url = $product->toUrl('canonical', ['absolute' => TRUE])->toString();
                    $default_variation = $product->getDefaultVariation();
                    $image_url = NULL;
                    $available_colors = [];

                    // Fetch product image from default variation
                    if ($default_variation && $default_variation->hasField('field_image') && !$default_variation->get('field_image')->isEmpty()) {
                      $image_file = $default_variation->get('field_image')->entity;
                      if ($image_file) {
                        $image_url = $this->fileUrlGenerator->generateAbsoluteString($image_file->getFileUri());
                      }
                    }
                    // Add result to matches
                    $matches[] = [
                      'value' => "{$product_title}",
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
            } catch (\Exception $e) {
              return new JsonResponse(['error' => 'Database query failed.','message' => $e->getMessage(),
            ], 500);
            }

            return $matches;
          }


    /**empt
     * ðŸ”¥ Fetch results from Solr.
     */
    private function getSolrResults($keys) {
      $matches = [];
      try {
        $config = $this->configFactory->get('search_api.server.apache_solr_server');
        
        // Extract Solr connection details
        $solr_host = Settings::get('solr_host') ?? $config->get('backend_config.connector_config.host');
        $solr_port = Settings::get('solr_port') ?? $config->get('backend_config.connector_config.port');
        $solr_core = Settings::get('solr_core') ?? $config->get('backend_config.connector_config.core');
        $solr_username = Settings::get('solr_username') ?? $config->get('backend_config.connector_config.username');
        $solr_password = Settings::get('solr_password') ?? $config->get('backend_config.connector_config.password');
        
            // Construct Solr query URL
        $solr_url = "http://{$solr_host}:{$solr_port}/solr/{$solr_core}/select";
        $solrResponse = $this->httpClient->get($solr_url, [
          'query' => [
            'q' => urlencode($keys),
            'defType' => 'edismax',
            'qf' => 'tm_X3b_en_title^1000 tm_X3b_en_shodes^500 tm_X3b_en_sku^1000',
            'pf' => 'tm_X3b_en_title^1000 tm_X3b_en_shodes^500 tm_X3b_en_sku^1000',
            'fq' => [
                        'status:true',  // Ensure only published products are returned
                        'bs_status_variation:true',
                        'bm_status_variation:true',
                      ],
                      'fl' => 'tm_X3b_en_product_title,tm_X3b_en_sku,tm_X3b_en_shodes,sm_field_image,ss_search_api_id,score',
                      'wt' => 'json',
                      'mm' => '1<70%',
                      'rows' => 10,
                    ],
                    'auth' => [$solr_username, $solr_password],
                    'http_errors' => false,
                  ]);
        
        
        
        // Decode JSON response safely
        $responseBody = $solrResponse->getBody()->getContents();
        $solrData = json_decode($responseBody, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
          return $matches;
        }
        
        if (!empty($solrData['response']['docs'])) {
          foreach ($solrData['response']['docs'] as $doc) {
            // Ensure the keys exist before accessing
            $product_title = null;
            if (isset($doc['tm_X3b_en_title'])) {
              if (is_array($doc['tm_X3b_en_title'])) {
                $product_title = reset($doc['tm_X3b_en_title']);
              } else {
                $product_title = $doc['tm_X3b_en_title'];
              }
            }
            if (empty($product_title)) {
              continue;
            }
            $sku = null;
            if (isset($doc['tm_X3b_en_sku'])) {
              if (is_array($doc['tm_X3b_en_sku'])) {
                $sku = reset($doc['tm_X3b_en_sku']);
              } else {
                $sku = $doc['tm_X3b_en_sku'];
              }
            }
            $shodes = null;
            if (isset($doc['tm_X3b_en_shodes'])) {
              if (is_array($doc['tm_X3b_en_shodes'])) {
                $shodes = reset($doc['tm_X3b_en_shodes']);
              } else {
                $shodes = $doc['tm_X3b_en_shodes'];
              }
            }
            // Ensure image exists
            $image_url = '';
            if (!empty($doc['sm_field_image'])) {
              $image_id = is_array($doc['sm_field_image']) ? reset($doc['sm_field_image']) : $doc['sm_field_image'];
              $file = \Drupal\file\Entity\File::load($image_id);
              if ($file) {
                $image_url = $this->fileUrlGenerator->generateAbsoluteString($file->getFileUri());
              }
            }
            // Fetch product URL
            $product_url = '';
            if (!empty($doc['ss_search_api_id'])) {
              $product_id = str_replace(['entity:commerce_product/', ':en'], '', $doc['ss_search_api_id']);
              $product = \Drupal\commerce_product\Entity\Product::load($product_id);
              if ($product) {
                $product_url = $product->toUrl('canonical', ['absolute' => TRUE])->toString();
              }
            }
            // Ensure valid product title and image
            $image_html = (!empty($image_url)) 
            ? "<img src='{$image_url}' alt='" . htmlspecialchars($product_title, ENT_QUOTES, 'UTF-8') . "' class='product-image' />"
            : "";
            
           // Build label HTML without unnecessary spaces
            $label_content = trim("
              <div class='autocomplete-suggestion-item'>
              {$image_html}
              <span class='autocomplete-suggestion-label'>" . htmlspecialchars($product_title, ENT_QUOTES, 'UTF-8') . "</span>
              </div>
              ");
            
            // Ensure no blank suggestions
            $matches[] = [
              'value' => trim("{$product_title} " . (!empty($sku) ? "(SKU: {$sku})" : "") . (!empty($shodes) ? " (Shodes: {$shodes})" : "")),
              'url' => $product_url,
              'label' => $label_content,
              'image' => $image_url,
            ];
          }
        }
      } catch (\Exception $e) {
        $error_message = "Solr failed: " . $e->getMessage();
        return new JsonResponse(['error' => $error_message], 500);
      }
      
      return $matches;
    }   
  }