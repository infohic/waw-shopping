<?php
/**
 * Created by PhpStorm.
 * User: ginger
 * Date: 04.02.19
 * Time: 12:37
 */

namespace Drupal\rg_import\Plugin\migrate\destination;

use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\Core\Entity\EntityInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\migrate\Plugin\migrate\destination\EntityContentBase;
use Drupal\migrate\Plugin\MigrationInterface;
use Drupal\migrate\Row;
use Drupal\migrate\Plugin\MigrateIdMapInterface;
use Drupal\Core\TypedData\TypedDataInterface;

/**
 * Provides node destination, updating only the non-empty fields.
 *
 * @MigrateDestination(
 *   id = "product_page",
 * )
 */
class ProductPage extends EntityContentBase
{

  /**
   * Entity type.
   *
   * @var string $entityType
   */
  public static $entityType = 'commerce_product';

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition, ?MigrationInterface $migration = NULL)
  {
    return parent::create($container, $configuration, 'entity:' . static::$entityType, $plugin_definition, $migration);
  }

  /**
   * Creates or loads an entity.
   *
   * @param \Drupal\migrate\Row $row
   *   The row object.
   * @param array $old_destination_id_values
   *   The old destination IDs.
   *
   * @return \Drupal\Core\Entity\EntityInterface
   *   The entity we are importing into.
   * @throws \Drupal\migrate\MigrateException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function getEntity(Row $row, array $old_destination_id_values) {
    $entity_id = $this->findEntityByGroup($row); //todo

    if (!empty($entity_id) && ($entity = $this->storage->load($entity_id))) {
      // Allow updateEntity() to change the entity.
      $entity = $this->updateEntity($entity, $row) ?: $entity;
    }
    else {
      // Attempt to ensure we always have a bundle.
      if ($bundle = $this->getBundle($row)) {
        $row->setDestinationProperty($this->getKey('bundle'), $bundle);
      }

      // Stubs might need some required fields filled in.
      if ($row->isStub()) {
        $this->processStubRow($row);
      }
      $entity = $this->storage->create($row->getDestination());
      $entity->enforceIsNew();
    }
    return $entity;
  }

  /**
   * Search product with such project number
   *
   * @param Row $row
   * @return int|string|null
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function findEntityByGroup(Row $row) {
    $entityId = null;
    $field_parent_code = $row->getSourceProperty('parent');
    $vid = $row->getDestinationProperty('variations');

    if ($field_parent_code === null) {
      if (empty($vid)) {
        return null;
      }
      $variation = ProductVariation::load($vid);
      if (!$variation) {
        return null;
      }
      return $variation->getProductId();
    }

    // TODO: Check if delete old variations is needed on each import
    $this->deleteOldRelations($row, $vid);
    $query = \Drupal::entityQuery('commerce_product')
      ->condition('type', $this->configuration["default_bundle"])
      ->condition('field_parent_code', $field_parent_code);
    $query->accessCheck(FALSE);
    $pids = $query->execute();

    if (!empty($pids)) {
      ksort($pids);
      $entityId = array_pop($pids);
      foreach ($this->storage->loadMultiple($pids) as $entity) {
        $entity->delete();
      }
      $variation = ProductVariation::load($vid);

    if ($variation instanceof ProductVariation) {
        $variation->get('product_id')->setValue($entityId);
        $variation->save();
      }
    }

    return $entityId;
  }

  /**
   * @param Row $row
   * @param null $vid
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function deleteOldRelations(Row $row, $vid = null)
  {
    //get all products with such variation
    $query = \Drupal::entityQuery('commerce_product')
      ->condition('variations', $vid);
    $pids = $query->accessCheck(false)->execute();

    foreach ($pids as $value) {
      $product = Product::load($value);
      $variations = $product->variations->getValue();
      foreach ($variations as $key => $variation) {
        if ($variation["target_id"] == $vid){
          unset($variations[$key]);
        }
      }
      $product->get('variations')->setValue($variations);
      $product->save();
    }

  }

  /**
   * {@inheritdoc}
   */
  protected function updateEntity(EntityInterface $entity, Row $row)
  {
    // By default, an update will be preserved.
    $rollback_action = MigrateIdMapInterface::ROLLBACK_PRESERVE;

    // Make sure we have the right translation.
    if ($this->isTranslationDestination()) {
      $property = $this->storage->getEntityType()->getKey('langcode');
      if ($row->hasDestinationProperty($property)) {
        $language = $row->getDestinationProperty($property);
        if (!$entity->hasTranslation($language)) {
          $entity->addTranslation($language);

          // We're adding a translation, so delete it on rollback.
          $rollback_action = MigrateIdMapInterface::ROLLBACK_DELETE;
        }
        $entity = $entity->getTranslation($language);
      }
    }

    // If the migration has specified a list of properties to be overwritten,
    // clone the row with an empty set of destination values, and re-add only
    // the specified properties.
    if (isset($this->configuration['overwrite_properties'])) {
      $clone = $row->cloneWithoutDestination();
      foreach ($this->configuration['overwrite_properties'] as $property) {
        $clone->setDestinationProperty($property, $row->getDestinationProperty($property));
      }
      $row = $clone;
    }

    foreach ($row->getDestination() as $field_name => $values) {
      $field = $entity->$field_name;
      if ($field instanceof TypedDataInterface) {
        //add variations to product
        if ($field_name == 'variations' && !empty($field->getValue())) {
          $old_values = [];
          foreach ($field->getValue() as $old_value) {
            $old_values[] = $old_value["target_id"];
          }
          $updated_values = array_merge($old_values, [$values]);
          $updated_values = array_unique($updated_values);
          $field->setValue($updated_values);
        } elseif ($field_name == 'field_brand' && !empty($values)) {
          $vocabulary = Vocabulary::load('brands');
          $term = \Drupal::entityTypeManager()
            ->getStorage('taxonomy_term')
            ->loadByProperties([
              'name' => $values,
              'vid' => $vocabulary->id(),
            ]);
          if (!isset($term)) {
            $term = Term::create([
              'name' => $values,
              'vid' => $vocabulary->id(),
            ]);
            $term->save();
          }
          $field->setValue($term);
        } elseif ($field_name == 'field_categories' && !empty($values)) {
          $values = max($values);
          $field->setValue($values);
        } elseif ($field_name == 'field_upsale' && !empty($values)) {
          foreach ($values as $value) {
            if ($value['key'] === 'UPSELL' && !empty($value['products'])) {
              $skus = $value['products'];
              $query = \Drupal::entityQuery('commerce_product_variation')
                ->accessCheck(FALSE)
                ->condition('sku', $skus, 'IN')
                ->condition('status', 1);
              $variations_ids = $query->execute();
              $variations = ProductVariation::loadMultiple($variations_ids);
              foreach ($variations as $variation) {
                $product_ids[] = $variation->getProductId();
              }
              $field->setValue($product_ids);
            } elseif ($value['key'] === 'UPSELL' && empty($value['products'])) {
              $field->setValue(NULL);
            }
          }
        }
        else {
          $field->setValue($values);
        }
      }
    }

    $this->setRollbackAction($row->getIdMap(), $rollback_action);

    // We might have a different (translated) entity, so return it.
    return $entity;
  }

}
