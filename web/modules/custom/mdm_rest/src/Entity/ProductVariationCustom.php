<?php

namespace Drupal\mdm_rest\Entity;

use Drupal\commerce\Entity\CommerceContentEntityBase;
use Drupal\commerce_product\Entity\ProductVariation;

class ProductVariationCustom extends ProductVariation
{

  public function getManufacturer()
  {
    return $this->get('manufacturer')->value;
  }

  public function getProductUse()
  {
    $variation_use = $this->get('use')->getValue();
    return trim(preg_replace('/\s+/', ' ', strip_tags($variation_use[0]['value'])));
  }

  public function getTexture()
  {
    $variation_texture = $this->get('texture')->getValue();
    return trim(preg_replace('/\s+/', ' ', strip_tags($variation_texture[0]['value'])));
  }

  public function getConcern()
  {
    $concern = $this->get('concern')->getValue();
    return trim(preg_replace('/\s+/', ' ', strip_tags($concern[0]['value'])));
  }

  public function getDepth()
  {
    return $this->get('depth')->value;
  }

  public function getHeight()
  {
    return $this->get('height')->getString();
  }

  public function getIsbn()
  {
    return $this->get('isbn')->getString();
  }

  public function getProductType()
  {
    return $this->get('producttype')->getString();
  }

  public function getEan13()
  {
    return $this->get('ean13')->getString();
  }

  public function getQuantity()
  {
    return $this->get('quantity')->getString();
  }

  public function getSize()
  {
    return $this->get('size')->getString();
  }

  public function getSupplierName()
  {
    return $this->get('suppliername')->getString();
  }

  public function getTypeOfProduct()
  {
    return $this->get('typofpro')->getString();
  }

  public function getVolume()
  {
    return $this->get('volume')->getString();
  }

  public function getWidth()
  {
    return $this->get('width')->getString();
  }

  public function getShortDescription()
  {
    $variation_short_description = $this->get('shodes')->getValue();
    return trim(preg_replace('/\s+/', ' ', strip_tags($variation_short_description[0]['value'])));
  }

  public function getDescription()
  {
    $variation_description = $this->get('description')->getValue();
    return trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));
  }

  public function getProductIngredients()
  {
    $variation_ingredients = $this->get('productingredients')->getValue();
    return trim(preg_replace('/\s+/', ' ', strip_tags($variation_ingredients[0]['value'])));
  }

  public function getCountryOfDistribution()
  {
    $variation_country_of_dis = $this->get('couofdis')->getValue();
    return trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_dis[0]['value'])));
  }

  public function getCountryOfOrigin()
  {
    $variation_country_of_or = $this->get('couofori')->getValue();
    return trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_or[0]['value'])));
  }

  public function getImageUrl()
  {
    $image_field = $this->get('field_image');
    $image = \Drupal::entityTypeManager()->getStorage('file')->load($image_field[0]->target_id);
    return $image->uri->url;
  }

  public function getGalleryUrls()
  {
    $gallery_field = $this->get('field_gallery');
    $gallery_urls = [];
    if (count($gallery_field) > 0) {
      foreach ($gallery_field as $gallery) {
        $item = \Drupal::entityTypeManager()->getStorage('file')->load($gallery->target_id);
        $gallery_urls[] = $item->uri->url;
      }
    }
    return $gallery_urls;
  }

  public function getColorName()
  {
    if ($this->hasField('attribute_color')) {
      $color = $this->getAttributeValue('attribute_color');
      return $color->name->value;
    }
    return null;
  }

  public function getColorCode()
  {
    if ($this->hasField('attribute_color')) {
      $color = $this->getAttributeValue('attribute_color');
      return $color->field_color->color;
    }
    return null;
  }

  public function getWeight()
  {
    return $this->weight->getValue();
  }

  public function getCapacity()
  {
    if ($this->hasField('attribute_capacity')) {
      $capacity = $this->getAttributeValue('attribute_capacity');
      return $capacity->name->value;
    }
    return null;
  }

}

