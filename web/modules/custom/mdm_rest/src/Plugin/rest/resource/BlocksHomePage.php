<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\mdm_rest\Helpers\DataBuilder\Block\AdBlockDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Category\BrandDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Node\SlideDataBuilder;
use Drupal\mdm_rest\Helpers\DataHelper;
use Drupal\node\Entity\Node;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\taxonomy\Entity\Term;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Provides a frontpage featured products block.
 *
 * @RestResource(
 *   id = "blocks_on_home_page_resource",
 *   label = @Translation("Frontpage blocks"),
 *   uri_paths = {
 *     "canonical" = "/api/v1/blocks-frontpage"
 *   }
 * )
 */
class BlocksHomePage extends ResourceBase
{

  /**
   * Responds to GET requests.
   */
  public function get()
  {
    $node = Node::load(1);
    $fieldBlocks = $node->field_blocks;
    $data = [];

    foreach ($fieldBlocks as $block) {
     if (!$block->entity) {
      continue;
      }
      $blockEntity = $block->entity;
  
      $blockData = [
      'title' => $blockEntity->hasField('field_name') && !$blockEntity->get('field_name')->isEmpty()
      ? $blockEntity->get('field_name')->value
      : null,
        'type' => $blockEntity->getType(),
      ];

      if ($blockEntity->field_brand) {
        $brands = [];
        foreach ($blockEntity->field_brand as $brand) {
          $taxonomyBrand = Term::load($brand->entity->id());
          $brands[] = BrandDataBuilder::create($taxonomyBrand)->getData();
        }
        $blockData['brands'] = $brands;
      }

      if ($blockEntity->field_slide) {
        $slides = [];
        foreach ($blockEntity->field_slide as $slide) {
          $slideEntity = $slide->entity;
          $slides[] = SlideDataBuilder::create($slideEntity)->getData();
        }
        $blockData['slides'] = $slides;
      }

      if ($blockEntity->field_ad_block) {
        $adBlockItems = [];
        foreach ($blockEntity->field_ad_block as $adBlock) {
          $adBlockEntity = $adBlock->entity;
          $adBlockItems[] = AdBlockDataBuilder::create($adBlockEntity)->getData();
        }
        $blockData['adBlockItems'] = $adBlockItems;
      }

      if ($blockEntity->field_products) {
        $products = $blockEntity->field_products->getString();
        $blockData['productIds'] = explode(', ', $products);
      }

      if ($blockEntity->field_collection) {
        $collections_string = $blockEntity->field_collection->getString();
        $collection_ids = explode(', ', $collections_string);
        foreach ($collection_ids as $key => $collection_id) {
          $term = Term::load($collection_id);

          $term_obj = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($collection_id);
          $image = DataHelper::getImageAbsoluteSrc($term_obj->field_image_1);

          $blockData['collections'][$key]['id'] = $term->id();
          $blockData['collections'][$key]['name'] = $term->getName();
          $blockData['collections'][$key]["body"] = trim(preg_replace('/\s+/', ' ', strip_tags($term_obj->description->value)));
          $blockData['collections'][$key]["image"] = $image;

          $entity_storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');

          $query = $entity_storage->getQuery()
            ->condition('field_collection', $collection_id)
            ->condition('status', 1)
            ->accessCheck(false);

          $vids = $query->execute();
          $variations = ProductVariation::loadMultiple($vids);
           foreach ($variations as $variation) {
             $blockData['collections'][$key]["product_ids"][] = $variation->get('product_id')->getString();
             $blockData['collections'][$key]["product_ids"] = array_unique($blockData['collections'][$key]["product_ids"]);
           }
        }
      }

      $data[] = $blockData;
    }

    $response = [
      'status' => 200,
      'type' => 'Frontpage blocks',
      'message' => t('Success'),
      'data' => $data ?? null,
    ];
    return new JsonResponse($response, 200);
  }
}
