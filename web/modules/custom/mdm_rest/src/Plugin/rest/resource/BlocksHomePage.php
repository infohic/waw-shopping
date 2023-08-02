<?php

namespace Drupal\mdm_rest\Plugin\rest\resource;

use Drupal\mdm_rest\Helpers\DataBuilder\Block\AdBlockDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Category\BrandDataBuilder;
use Drupal\mdm_rest\Helpers\DataBuilder\Node\SlideDataBuilder;
use Drupal\node\Entity\Node;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\taxonomy\Entity\Term;
use Laminas\Diactoros\Response\JsonResponse;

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
      $blockEntity = $block->entity;
      $blockData = [
        'title' => $blockEntity->field_name->value,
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
        $collections = $blockEntity->field_collection->getString();
        $blockData['collectionIds'] = explode(', ', $collections);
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
