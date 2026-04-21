<?php

namespace Drupal\rg_import\Plugin\migrate\process;

use DateTime;
use DateTimeZone;
use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\ProductAttribute;
use Drupal\commerce_product\Entity\ProductAttributeValue;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_stock\StockTransactionsInterface;
use Drupal\Component\Transliteration\TransliterationInterface;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StreamWrapper\PublicStream;
use Drupal\file\Entity\File;
use Drupal\image\Entity\ImageStyle;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;
use Drupal\physical\Weight;
use Drupal\physical\WeightUnit;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Language\LanguageInterface;


/**
 * This plugin generates entities within the process plugin.
 *
 * @MigrateProcessPlugin(
 *   id = "variation_generate"
 * )
 *
 * @see EntityLookup
 *
 * All the configuration from the lookup plugin applies here. In its most
 * simple form, this plugin needs no configuration. If there are fields on the
 * generated entity that are required or need some value, their values can be
 * provided via values and/or default_values configuration options.
 *
 * Example usage with values and default_values configuration:
 * @code
 * destination:
 *   plugin: 'entity:node'
 * process:
 *   type:
 *     plugin: default_value
 *     default_value: page
 *   foo: bar
 *   field_tags:
 *     plugin: variation_generate
 *     source: tags
 *     default_values:
 *       description: Default description
 *     values:
 *       field_long_description: some_source_field
 *       field_foo: '@foo'
 * @endcode
 */
class VariationGenerate extends ProcessPluginBase implements ContainerFactoryPluginInterface
{
  private $default_image_url;

  /**
   * The row from the source to process.
   *
   * @var \Drupal\migrate\Row
   */
  protected $row;

  /**
   * The MigrateExecutable instance.
   *
   * @var \Drupal\migrate\MigrateExecutable
   */
  protected $migrateExecutable;

  /**
   * The get process plugin instance.
   *
   * @var \Drupal\migrate\Plugin\migrate\process\Get
   */
  protected $getProcessPlugin;

  /**
   * The transliteration service.
   *
   * @var \Drupal\Component\Transliteration\TransliterationInterface
   */
  protected $transliteration;

  /**
   * @var array of available filters
   */
  protected $existed_attributes = [
    'color' => 'color',
    'capacity' => 'capacity',
    'scent' => 'scent',
    'size' => ['sizews', 'wpsize']
  ];

  /**
   * Constructs a VariationGenerate plugin.
   *
   * @param array $configuration
   *   The plugin configuration.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   * @param \Drupal\Component\Transliteration\TransliterationInterface $transliteration
   *   The transliteration service.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, TransliterationInterface $transliteration)
  {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->transliteration = $transliteration;
    $this->default_image_url = PublicStream::baseUrl() . '/products/default.png';
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition)
  {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('transliteration')
    );
  }

  /**
   * EntityGenerate constructor.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $pluginId
   *   The plugin_id for the plugin instance.
   * @param mixed $pluginDefinition
   *   The plugin implementation definition.
   * @param \Drupal\migrate\Plugin\MigrationInterface $migration
   *   The migration.
   * @param \Drupal\Core\Entity\EntityManagerInterface $entityManager
   *   The $entityManager instance.
   * @param \Drupal\Core\Entity\EntityReferenceSelection\SelectionPluginManagerInterface $selectionPluginManager
   *   The $selectionPluginManager instance.
   * @param \Drupal\migrate\Plugin\MigratePluginManager $migratePluginManager
   *   The MigratePluginManager instance.
   */

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrateExecutable, Row $row, $destinationProperty)
  {
    $this->row = $row;
    $this->migrateExecutable = $migrateExecutable;

    $source = $this->row->getSource();
    if ($source["sku"]) {
      if ($vids = $this->ifVariationExist($source["sku"])) {
        $result = $this->updateEntity($source, $vids);
      } else {
        $result = $this->generateEntity($source);
      }
      \Drupal::database()->update('product_sku')
        ->fields([
          'imported' => WAS_PROCESSED,
          'status' => STATUS_IMPORTED,
        ])
        ->condition('sku', $source["sku"], '=')
        ->execute();
    }

    return $result;
  }

  /**
   * Set variation field values for a given value.
   *
   * @param string $value
   *   Value to use in creation of the entity.
   *
   * @param $variation
   * @return int|string
   *   The variation id of the generated entity.
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Drupal\Core\TypedData\Exception\ReadOnlyException
   */
  protected function setVariationFields(array $value, ProductVariation $variation)
  {
    $original_price = new Price(0, 'USD');
    $discount_amount = new Price(0, 'USD');

    $variation_id = $variation->id();

    if ($value['attr']['ReaToPub']) {
      $variation->set('status', $value['attr']['ReaToPub']);
    } else {
      $variation->set('status', FALSE);
      $variation->save();
      return $variation_id;
    }

    if (!empty($value['images'])) {
      // Main image
      $main_image_uri = $value['images'][0];
      $path_parts = pathinfo(parse_url($main_image_uri, PHP_URL_PATH));
      $filename = $path_parts['basename'];
      $public_uri = 'public://products/' . $filename;

      $existing_file_ids = \Drupal::entityQuery('file')
        ->condition('uri', $public_uri)
        ->accessCheck(false)
        ->execute();

      if (!empty($existing_file_ids)) {
        $file_id = reset($existing_file_ids);
        $file = File::load($file_id);
      } else {
        $data = file_get_contents($main_image_uri);
        $uri = FALSE;

        if ($data !== FALSE) {
            $directory = 'public://products';
            \Drupal::service('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY);
          $uri = 'public://products/' . basename(parse_url($main_image_uri, PHP_URL_PATH));
          file_put_contents(\Drupal::service('file_system')->realpath($uri), $data);
        }
        if ($uri !== FALSE) {
          $file = File::create([
            'uri' => $uri,
          ]);
          $file->save();
        } else {
          $file_ids = \Drupal::entityQuery('file')
            ->condition('uri', $this->default_image_url)
            ->accessCheck(false)
            ->execute();

          if (!empty($file_ids)) {
            // Load the existing file
            $file_id = reset($file_ids);
            $file = File::load($file_id);
          } else {
            
         $data = file_get_contents($this->default_image_url);
            $uri = FALSE;

            if ($data !== FALSE) {
              $directory = 'public://products';
              $file_system = \Drupal::service('file_system');

              $file_system->prepareDirectory(
                $directory,
                FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS
              );

              $filename = basename(parse_url($this->default_image_url, PHP_URL_PATH));
              $uri = $directory . '/' . $filename;

              $real_path = $file_system->realpath($directory) . '/' . $filename;

              file_put_contents($real_path, $data);
            }
            $file = File::create([
              'uri' => $uri,
            ]);
            $file->save();
          }
        }
      }

      $image_style_product_page = ImageStyle::load('webp_product_page_560x850');
      $product_page_destination_uri = $image_style_product_page->buildUri($file->uri->value);
      if (!file_exists($product_page_destination_uri)) {
        $image_style_product_page->createDerivative($file->uri->value, $product_page_destination_uri);
      }

      $image_style_product_small = ImageStyle::load('webp_');
      $product_small_destination_uri = $image_style_product_small->buildUri($file->uri->value);
      if (!file_exists($product_small_destination_uri)) {
        $image_style_product_small->createDerivative($file->uri->value, $product_small_destination_uri);
      }

      $variation->field_image->setValue([
        'target_id' => $file->id(),
        'alt' => $value['attr']['Name'] ?? 'Title'
      ]);

      // Gallery images
      array_shift($value['images']); // Deleting first image as it is the main one
      $gallery = [];
      if (!empty($value['images'])) {
        foreach ($value['images'] as $k => $image) {
          if ($image !== null) {
            $gallery_path_parts = pathinfo(parse_url($image, PHP_URL_PATH));
            $gallery_filename = $gallery_path_parts['basename'];
            $gallery_public_uri = 'public://products/gallery/' . $gallery_filename;

            $existing_gallery_file_ids = \Drupal::entityQuery('file')
              ->condition('uri', $gallery_public_uri)
              ->accessCheck(false)
              ->execute();

            if (!empty($existing_gallery_file_ids)) {
              $gallery_file_id = reset($existing_gallery_file_ids);
              $gallery_file = File::load($gallery_file_id);
            } else {
              $data = file_get_contents($image);
              $gallery_uri = FALSE;

              if ($data !== FALSE) {
                $directory = 'public://products/gallery';
                $file_system = \Drupal::service('file_system');

                $file_system->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

                $filename = basename(parse_url($image, PHP_URL_PATH));
                $gallery_uri = $directory . '/' . $filename;

                $real_path = $file_system->realpath($directory) . '/' . $filename;

                file_put_contents($real_path, $data);
              }
              // $gallery_uri = system_retrieve_file($image, 'public://products/gallery', FALSE, FileSystemInterface::EXISTS_REPLACE);
              if ($gallery_uri !== FALSE) {
                $gallery_file = File::create([
                  'uri' => $gallery_uri,
                ]);
                $gallery_file->save();
              } else {
                $gallery_file_ids = \Drupal::entityQuery('file')
                  ->condition('uri', $this->default_image_url)
                  ->accessCheck(false)
                  ->execute();

                if (!empty($gallery_file_ids)) {
                  // Load the existing file
                  $gallery_file_id = reset($gallery_file_ids);
                  $gallery_file = File::load($gallery_file_id);
                } else {
                  $data = file_get_contents($this->default_image_url);
                  $gallery_uri = FALSE;

                  if ($data !== FALSE) {
                    $directory = 'public://products';
                    $file_system = \Drupal::service('file_system');

                    $file_system->prepareDirectory(
                      $directory,
                      FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS
                    );

                    $filename = basename(parse_url($this->default_image_url, PHP_URL_PATH));
                    $gallery_uri = $directory . '/' . $filename;

                    $real_path = $file_system->realpath($directory) . '/' . $filename;

                    file_put_contents($real_path, $data);
                  }
                //  $gallery_uri = system_retrieve_file($this->default_image_url, 'public://products', FALSE, FileSystemInterface::EXISTS_REPLACE);
                  $gallery_file = File::create([
                    'uri' => $gallery_uri,
                  ]);
                  $gallery_file->save();
                }
              }
            }

            $product_small_gallery_uri = $image_style_product_small->buildUri($gallery_file->uri->value);
            if (!file_exists($product_small_gallery_uri)) {
              $image_style_product_small->createDerivative($gallery_file->uri->value, $product_small_gallery_uri);
            }

            $gallery[$k] = [
              'target_id' => $gallery_file->id(),
              'alt' => $value['attr']['Name'] ?? 'Title'
            ];
          }
        }
      }

      if ($variation->hasField('field_gallery')) {
        $variation->set('field_gallery', $gallery);
      }
    } else {
      // Check if the file exists in the file_managed table
      $file_ids = \Drupal::entityQuery('file')
        ->condition('uri', $this->default_image_url)
        ->accessCheck(false)
        ->execute();

      if (!empty($file_ids)) {
        // Load the existing file
        $file_id = reset($file_ids);
        $file = File::load($file_id);
      } else {
        $data = file_get_contents($this->default_image_url);
        $uri = FALSE;

        if ($data !== FALSE) {
          $directory = 'public://products';
          $file_system = \Drupal::service('file_system');

          $file_system->prepareDirectory(
            $directory,
            FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS
          );

          $filename = basename(parse_url($this->default_image_url, PHP_URL_PATH));
          $uri = $directory . '/' . $filename;

          $real_path = $file_system->realpath($directory) . '/' . $filename;

          file_put_contents($real_path, $data);
        }
   
        $file = File::create([
          'uri' => $uri,
        ]);
        $file->save();
      }

      // Load the image styles
      $image_style_product_page = ImageStyle::load('webp_product_page_560x850');
      if ($image_style_product_page) {
        $product_page_destination_uri = $image_style_product_page->buildUri($file->uri->value);
        if (!file_exists($product_page_destination_uri)) {
          $image_style_product_page->createDerivative($file->uri->value, $product_page_destination_uri);
        }
      }

      $image_style_product_small = ImageStyle::load('webp_');
      $product_small_destination_uri = $image_style_product_small->buildUri($file->uri->value);

      // Create derivative if it doesn't exist
      if (!file_exists($product_small_destination_uri)) {
        $image_style_product_small->createDerivative($file->getFileUri(), $product_small_destination_uri);
      }

      // Set the field_image value
      if ($variation->hasField('field_image')) {
        $variation->set('field_image', [
          'target_id' => $file->id(),
          'alt' => $value['attr']['Name'] ?? 'Title',
        ]);
      }
    }

    $categories = $this->row->getDestinationProperty('field_categories');
    if (!empty($categories)) {
      $variation->set('field_category', $categories);
    }

    // Setting Brand taxonomy
    if (!empty($value['attr']['Manufacturer']) || !empty($value['attr']['BrandName'])) {
      $brand_name = $value['attr']['Manufacturer'] ?? $value['attr']['BrandName'];
      $vocabulary = Vocabulary::load('brands');

      $parent_term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['name' => 'Shop By Brand']);
      $parent_term = reset($parent_term);

      $term_exists = \Drupal::entityTypeManager()
        ->getStorage('taxonomy_term')
        ->loadByProperties([
          'name' => $brand_name,
          'vid' => $vocabulary->id(),
          'parent' => $parent_term->id(),
        ]);

      if (empty($term_exists)) {
        $term = Term::create([
          'vid' => $vocabulary->id(),
          'name' => $brand_name,
          'parent' => $parent_term->id(),
        ]);
        $term->save();
        $variation->set('field_brand', $term);
      } else {
        $term = reset($term_exists);
        $variation->set('field_brand', $term);
      }
    }

    // Setting Collections taxonomy
    if (isset($value['attr']['collections'])) {
      $collection_vocabulary = Vocabulary::load('product_collections');

      $collection_term_exists = \Drupal::entityTypeManager()
        ->getStorage('taxonomy_term')
        ->loadByProperties([
          'name' => $value['attr']['collections'],
          'vid' => $collection_vocabulary->id(),
        ]);

      if (empty($collection_term_exists)) {
        $collection_term = Term::create([
          'vid' => $collection_vocabulary->id(),
          'name' => $value['attr']['collections'],
          'parent' => 0,
        ]);
        $collection_term->save();
        $variation->set('field_collection', $collection_term);
      } else {
        $collection_term = reset($collection_term_exists);
        $variation->set('field_collection', $collection_term);
      }
    } else {
      $variation->set('field_collection', NULL);
    }

    // Setting Suppliers taxonomy
    if (!empty($value['attr']['SupplierName']) || !empty($value['attr']['wawpetsuppliername'])) {
      $supplier_name = $value['attr']['SupplierName'] ?? $value['attr']['wawpetsuppliername'];
      $suppliers_vocabulary = Vocabulary::load('suppliers');

      $suppliers_term_exists = \Drupal::entityTypeManager()
        ->getStorage('taxonomy_term')
        ->loadByProperties([
          'name' => $supplier_name,
          'vid' => $suppliers_vocabulary->id()
        ]);

      if (empty($suppliers_term_exists)) {
        $supplier_term = Term::create([
          'vid' => $suppliers_vocabulary->id(),
          'name' => $supplier_name,
          'parent' => 0,
        ]);
        $supplier_term->save();
        $variation->set('field_supplier', $supplier_term);
      } else {
        $supplier_term = reset($suppliers_term_exists);
        $variation->set('field_supplier', $supplier_term);
      }
    }

    //to set values for fields
    foreach ($value["attr"] as $key => $attribute) {
      //skip field process if no value

      $fieldName = $this->transformToMachineNumber($key);

      if ($variation->hasField($fieldName)) {

        //datetime
        $field_type = $variation->get($fieldName)->getFieldDefinition()->getType();
        if ($field_type == 'datetime') {
          $attribute = substr($attribute, 0, -6);
        } //textarea
        elseif ($field_type == 'text_long') {
          $variation->$fieldName->setValue([
            'value' => $attribute,
            'format' => 'full_html',
          ]);
          continue;
        }

        //price field
        if ($fieldName == 'price') {
          $attribute = new Price((string)$attribute, 'USD');
          $variation->set('field_final_price', $attribute);
          continue;
        }
        if ($fieldName == 'costprice') {
          $attribute = new Price((string)$attribute, 'USD');
          $variation->set('field_cost_price', $attribute);
          continue;
        }
        if ($fieldName == 'pritaxexc') {
          $variation->set('pritaxexc', $value['attr']['PriTaxExc']);
          $attribute = new Price((string)$attribute, 'USD');
          $original_price = $attribute;
          $variation->set('field_price_original', $attribute);
          $variation->set('price', $attribute);
          continue;
        }
        if ($fieldName == 'discountamount') {
          $discount_amount = new Price((string)$attribute, 'USD');
          $variation->set('field_discount_amount', $discount_amount);
          continue;
        }
        if ($fieldName == 'discountpercent') {
          $percent_discount = (float)$attribute/100;
          $discount_amount = $original_price->multiply($percent_discount);
          $discount_amount = \Drupal::getContainer()->get('commerce_price.rounder')->round($discount_amount);
          $variation->set('field_discount_amount', $discount_amount);
          continue;
        }
        if ($fieldName == 'weight') {
          $attribute = explode(' ', $attribute);
          $attribute = new Weight($attribute[0], WeightUnit::KILOGRAM);
          $variation->set('weight', $attribute);
        }
        // Gift box boolean from API field EnaAsGif
        if ($fieldName == 'enaasgif') {
          $fieldToSet = $variation->bundle() === 'gift_box' ? 'enaasgif' : 'field_enable_as_gift';
          $variation->set($fieldToSet, (bool) $attribute);
          continue;
        }

        // Volume unit from API field VolumeUnit
        if ($fieldName == 'volumeunit') {
          $fieldToSet = $variation->bundle() === 'gift_box' ? 'volumeunit' : 'field_volume_unit';
          $variation->set($fieldToSet, is_numeric($attribute) ? (float) $attribute : NULL);
          continue;
        }
        if ($fieldName == 'proenddat') {
          $promo_end_date = $attribute;
          $end_date_time = new DateTime($promo_end_date, new DateTimeZone('UTC'));
          continue;
        } else {
          $end_date_time = new DateTime('now', new DateTimeZone('UTC'));
        }
        if ($fieldName == 'proendhou') {
          $promo_end_hours = (int)$attribute - 3;
          continue;
        } else {
          $promo_end_hours = -3;
        }

        //variation attributes
        $machine_name = $this->arraySearchRecursive($fieldName, $this->existed_attributes);

        if ($machine_name && $variation->hasField("attribute_$machine_name") && $fieldName && $attribute !== null) {

          if ($machine_name === 'capacity') {
            $attribute = (int) $attribute;
            if ($attribute < 1000) {
              $attribute = $attribute . ' ml';
            } else {
              $attribute = $attribute / 1000;
              $attribute = $attribute . ' l';
            }
          }

          // Retrieve or create attribute value
          if ($machine_name === 'color') {
            $attribute_value = $this->createOrRetrieveAttributeValue($machine_name, trim($attribute), $value['attr']['color_hex']);
          } else {
            $attribute_value = $this->createOrRetrieveAttributeValue($machine_name, trim($attribute));
          }
          $variation->set("attribute_$machine_name", $attribute_value->id());
          continue;
        } elseif ($machine_name && $variation->hasField("attribute_$machine_name") && $fieldName && $attribute == null) {
          $variation->set("attribute_$machine_name", null);
        }

        $variation->set($fieldName, $attribute);
      }
    }

    if (isset($value['attr']['ProEndDat'])) {
      $imported_end_date = $value['attr']['ProEndDat'] ?: 'now';
      $end_date_time = new DateTime($imported_end_date, new DateTimeZone('UTC'));

      $imported_hours = $value['attr']['ProEndHou'] ? $value['attr']['ProEndHou'] - 3 : -3;

      $end_date_time->modify($imported_hours . ' hours');
      $promo_ending = $end_date_time->format('Y-m-d\TH:i:sP');
      $variation->set('field_promo_end_date', $promo_ending);
    } else {
      $variation->set('field_promo_end_date', NULL);
    }

    if (isset($value['attr']['SaleMessage'])) {
      $variation->set('salemessage', $value['attr']['SaleMessage']);
    } else {
      $variation->set('salemessage', NULL);
    }
    // Enable As Gift
    if (isset($value['attr']['EnaAsGif'])) {
      $fieldToSet = $variation->bundle() === 'gift_box' ? 'enaasgif' : 'field_enable_as_gift';
      $variation->set($fieldToSet, (bool) $value['attr']['EnaAsGif']);
    } else {
      $fieldToSet = $variation->bundle() === 'gift_box' ? 'enaasgif' : 'field_enable_as_gift';
      $variation->set($fieldToSet, FALSE);
    }

    // Volume Unit
    if (isset($value['attr']['VolumeUnit']) && is_numeric($value['attr']['VolumeUnit'])) {
      $fieldToSet = $variation->bundle() === 'gift_box' ? 'volumeunit' : 'field_volume_unit';
      $variation->set($fieldToSet, (float) $value['attr']['VolumeUnit']);
    } else {
      $fieldToSet = $variation->bundle() === 'gift_box' ? 'volumeunit' : 'field_volume_unit';
      $variation->set($fieldToSet, NULL);
    }

    if (isset($value['attr']['OnSale']) && $value['attr']['OnSale'] === 'Yes') {
      $calculated_price = $original_price->subtract($discount_amount);
      $variation->set('price', $calculated_price);
    } else {
      $variation->set('field_discount_amount', NULL);
    }

    //set title
    $temp_title = $value['attr']['Name'] ?? 'Title';
    if ($temp_title) {
      $title = $temp_title;
    }

    $variation->set('title', trim(strip_tags($title)));

    // Setting 1 loyalty point per currency point for each variation
//    $variation->set('field_loyalty_points', new Price('1', 'USD'));

    try {
      $variation->save();
    } catch (\Exception $exception) {
      \Drupal::logger('variation_generate_cron')->error('Issue with saving variation with SKU: @sku. Message: @message, data: @data', [
        '@sku' => $value['sku'],
        '@message' => $exception->getMessage(),
        '@data' => print_r($variation->toArray(), TRUE),
      ]);
      return $variation_id;
    }

    /*
      TODO: To change import for multistore I see several options:
        1. Create dummy product, if we create new variation, and temporary set variation to this product
        2. Create custom patch for commerce store, or upgrade existing patch
        3. Run import second time for new products
    */
    // Updating stock
    /** @var \Drupal\commerce_stock\StockServiceManager $stock_service_manager */
    $stock_service_manager = \Drupal::service('commerce_stock.service_manager');

    $stock_level = intval($stock_service_manager->getStockLevel($variation));
    if (empty($value['attr']['Quantity'])) {
      $value['attr']['Quantity'] = 0;
    }
    $stock_difference = (int)$value['attr']['Quantity'] - $stock_level;

    if ($stock_difference !== 0) {
      $stock_service_manager->createTransaction($variation, 1, '', $stock_difference, 0, 'USD', StockTransactionsInterface::STOCK_IN, ['data' => []]);
    }

    if (!empty($value['attr']['Quantity']) && (int)$value['attr']['Quantity'] === 0) {
      $variation->set('field_out_of_stock', 'Out of stock');
    } else {
      $variation->set('field_out_of_stock', NULL);
    }

    $variation->save();
    return $variation_id;
  }

  /**
   * Update existing Variation
   *
   * @param $value
   * @param $vid
   * @return int|string|null
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Drupal\Core\TypedData\Exception\ReadOnlyException
   */
  protected function updateEntity($value, $vid)
  {
    $variation = ProductVariation::load($vid);
    $vid = $this->setVariationFields($value, $variation);
    return $vid;
  }

  /**
   * @param $value
   * @return int|string
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Drupal\Core\TypedData\Exception\ReadOnlyException
   */
  protected function generateEntity($value)
  {
    $variation = ProductVariation::create([
      'type' => $this->configuration["type"],
      'sku' => $value["sku"],
    ]);
    $vid = $this->setVariationFields($value, $variation);
    return $vid;
  }

  /**
   * Check if exist variation with such sku
   *
   * @param null $sku
   * @return mixed|null
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function ifVariationExist($sku = null)
  {
    $vid = null;
    $query = \Drupal::entityQuery('commerce_product_variation')
      ->condition('sku', $sku, '=');
    $vids = $query->accessCheck(false)->execute();

    if (is_array($vids)) {
      $vid = array_pop($vids);
      foreach ($vids as $id) {
        $variation = ProductVariation::load($id);
        if (!$variation->getProductId()) {
          $variation->set('product_id', 1);
        }
        $variation->delete();
      }
    }
    return $vid;
  }

  /**
   * {@inheritdoc}
   * @throws EntityStorageException
   */
  protected function createOrRetrieveAttributeValue($attribute_name, $value, $hexcode = null) {
    $attribute = ProductAttribute::load($attribute_name);

    // Check existing attribute values
    if ($attribute_name === 'color' && $hexcode !== null) {
      $attribute_value = \Drupal::entityTypeManager()->getStorage('commerce_product_attribute_value')->loadByProperties([
        'attribute' => $attribute->id(),
        'name' => $value,
        'field_color' => $hexcode
      ]);
    } else {
      $attribute_value = \Drupal::entityTypeManager()->getStorage('commerce_product_attribute_value')->loadByProperties([
        'attribute' => $attribute->id(),
        'name' => $value
      ]);
    }

    if (!empty($attribute_value)) {
      return reset($attribute_value);
    }

    // Create new attribute value if it does not exist
    if ($attribute_name === 'color' && $hexcode !== null) {
      $new_attribute_value = ProductAttributeValue::create([
        'attribute' => $attribute->id(),
        'name' => $value,
        'field_color' => $hexcode
      ]);
    } else {
      $new_attribute_value = ProductAttributeValue::create([
        'attribute' => $attribute->id(),
        'name' => $value
      ]);
    }

    $new_attribute_value->save();

    return $new_attribute_value;
  }

  /**
   * {@inheritdoc}
   */
  protected function transformToMachineNumber($value)
  {
    $new_value = $this->transliteration->transliterate($value, LanguageInterface::LANGCODE_DEFAULT, '_');
    $new_value = strtolower($new_value);
    $new_value = preg_replace('/[^a-z0-9_]+/', '_', $new_value);
    return preg_replace('/_+/', '_', $new_value);
  }

  /**
   * {@inheritdoc}
   */
  protected function arraySearchRecursive($needle, $haystack) {
    foreach ($haystack as $key => $value) {
      if (is_array($value)) {
        if (in_array($needle, $value)) {
          return $key;
        }
      } else {
        if ($value === $needle) {
          return $key;
        }
      }
    }
    return false;
  }
}



