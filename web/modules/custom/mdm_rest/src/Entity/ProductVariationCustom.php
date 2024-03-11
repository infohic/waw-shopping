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
    if($this->hasField('use') && $this->get('use')->getValue()) {
      $variation_use = $this->get('use')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($variation_use[0]['value'])));
    }
    return null;
  }

  public function getTexture()
  {
    if($this->hasField('texture') && $this->get('texture')->getValue()) {
      $variation_texture = $this->get('texture')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($variation_texture[0]['value'])));
    }
    return null;
  }

  public function getConcern()
  {
    if($this->hasField('concern') && $this->get('concern')->getValue()) {
      $concern = $this->get('concern')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($concern[0]['value'])));
    }
    return null;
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
    if ($this->hasField('shodes') && $this->get('shodes')->getValue()) {
      $variation_short_description = $this->get('shodes')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($variation_short_description[0]['value'])));
    }
    return null;
  }

  public function getDescription()
  {
    if ($this->hasField('description') && $this->get('description')->getValue()) {
      $variation_description = $this->get('description')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($variation_description[0]['value'])));
    }
    return null;
  }

  public function getProductIngredients()
  {
    if ($this->hasField('productingredients') && $this->get('productingredients')->getValue()) {
      $variation_ingredients = $this->get('productingredients')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($variation_ingredients[0]['value'])));
    }
    return null;
  }

  public function getCountryOfDistribution()
  {
    if ($this->hasField('couofdis') && $this->get('couofdis')->getValue()) {
      $variation_country_of_dis = $this->get('couofdis')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_dis[0]['value'])));
    }
    return null;
  }

  public function getCountryOfOrigin()
  {
    if ($this->hasField('couofori') && $this->get('couofori')->getValue()) {
      $variation_country_of_or = $this->get('couofori')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($variation_country_of_or[0]['value'])));
    }
    return null;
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
    if ($this->hasField('attribute_color') && $this->getAttributeValue('attribute_color')) {
      $color = $this->getAttributeValue('attribute_color');
      return $color->name->value;
    }
    return null;
  }

  public function getColorCode()
  {
    if ($this->hasField('attribute_color') && $this->getAttributeValue('attribute_color')) {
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
    if ($this->hasField('attribute_capacity') && $this->getAttributeValue('attribute_capacity')) {
      $capacity = $this->getAttributeValue('attribute_capacity');
      return $capacity->name->value;
    }
    return null;
  }

  public function getScentName()
  {
    if ($this->hasField('attribute_scent') && $this->getAttributeValue('attribute_scent')) {
      $scent = $this->getAttributeValue('attribute_scent');
      return $scent->name->value;
    }
    return null;
  }

  public function getScentImage()
  {
    if ($this->hasField('attribute_scent') && $this->getAttributeValue('attribute_scent')) {
      $scent = $this->getAttributeValue('attribute_scent');
      $scent_image = \Drupal::entityTypeManager()->getStorage('file')->load($scent->field_image->target_id);
      return $scent_image->uri->url;
    }
    return null;
  }

  public function getSaleMessage() {
    if ($this->hasField('salemessage') && $this->get('salemessage')->getValue()) {
      $sale_message = $this->get('salemessage')->getValue();
      return trim(preg_replace('/\s+/', ' ', strip_tags($sale_message[0]['value'])));
    }
    return null;
  }
  public function getDiscountedPrice() {
    return $this->get('pritaxexc')->getString();
  }

  public function getPromoEndDate() {
    return $this->get('field_promo_end_date')->getString();
  }
}

