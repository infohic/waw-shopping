<?php

namespace Drupal\mdm_rest\Entity;

use Drupal\commerce\Entity\CommerceContentEntityBase;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\taxonomy\Entity\Term;
use Drupal\file\Entity\File;
use Drupal\Core\Url;
use Drupal\Core\File\FileUrlGeneratorInterface;

class ProductVariationCustom extends ProductVariation
{

  public function getManufacturer()
  {
    if($this->hasField('field_brand') && $this->get('field_brand')->getString()) {
      $brand_id = $this->get('field_brand')->getString();
      $brand = Term::load($brand_id);
      return $brand ? Term::load($brand_id)->getName() : null;
    }
    return null;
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

  public function getDepth()
  {
    if ($this->hasField('depth') && $this->get('depth')->getString()) {
      return $this->get('depth')->getString();
    }
    return null;
  }

  public function getHeight()
  {
    if ($this->hasField('height') && $this->get('height')->getString()) {
      return $this->get('height')->getString();
    }
    return null;
  }

  public function getIsbn()
  {
    if ($this->hasField('isbn') && $this->get('isbn')->getString()) {
      return $this->get('isbn')->getString();
    }
    return null;
  }

  public function getProductType()
  {
    if ($this->hasField('producttype') && $this->get('producttype')->getString()) {
      return $this->get('producttype')->getString();
    }
    return null;
  }

  public function getEan13()
  {
    if ($this->hasField('ean13') && $this->get('ean13')->getString()) {
      return $this->get('ean13')->getString();
    }
    return null;
  }

  public function getQuantity()
  {
    if ($this->hasField('quantity') && $this->get('quantity')->getString()) {
      return $this->get('quantity')->getString();
    }
    return null;
  }

  public function getSize()
  {
    if ($this->hasField('size') && $this->get('size')->getString()) {
      return $this->get('size')->getString();
    }
    return null;
  }

  public function getSupplierName()
  {
    if ($this->hasField('suppliername') && $this->get('suppliername')->getString()) {
      return $this->get('suppliername')->getString();
    }
    return null;
  }

  public function getTypeOfProduct()
  {
    if ($this->hasField('typofpro') && $this->get('typofpro')->getString()) {
      return $this->get('typofpro')->getString();
    }
    return null;
  }

  public function getVolume()
  {
    if ($this->hasField('volume') && $this->get('volume')->getString()) {
      return $this->get('volume')->getString();
    }
    return null;
  }

  public function getWidth()
  {
    if ($this->hasField('width') && $this->get('width')->getString()) {
      return $this->get('width')->getString();
    }
    return null;
  }

  /**
   * Get the image URL of the product variation.
   *
   * @return string|null
   *   The URL of the image, or NULL if no image is available.
   */
  /**
   * Get the image URL of the product variation.
   *
   * @return string|null
   *   The URL of the image, or NULL if no image is available.
   */
public function getImageUrl(): ?string {
    $image_field = $this->get('field_image')->first();

    if ($image_field && !empty($image_field->target_id)) {
        $file = \Drupal::entityTypeManager()->getStorage('file')->load($image_field->target_id);

        if ($file instanceof \Drupal\file\Entity\File) {
            // Use the FileUrlGenerator service to get absolute URL
            $file_url_generator = \Drupal::service('file_url_generator');
            $absolute_url = $file_url_generator->generateAbsoluteString($file->getFileUri());

            // Convert absolute URL to relative path
            $path = parse_url($absolute_url, PHP_URL_PATH);
            return $path;
        }
    }

    return NULL;
}



  public function getGalleryUrls()
  {
    if (!$this->hasField('field_gallery')) {
      return [];
    }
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
    if ($this->hasField('weight')) {
      return $this->weight->getValue();
    }
    return null;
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

      // Check if the field_image and target_id exist
      if (!empty($scent->field_image) && !empty($scent->field_image->target_id)) {
        $scent_image = \Drupal::entityTypeManager()->getStorage('file')->load($scent->field_image->target_id);

        // Ensure the file entity is loaded before accessing properties
        if ($scent_image && !empty($scent_image->uri)) {
          return $scent_image->uri->url;
        }
      }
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

  public function getDiscountedPrice()
  {
    if ($this->hasField('pritaxexc') && $this->get('pritaxexc')->getString()) {
      return $this->get('pritaxexc')->getString();
    }
    return null;
  }

  public function getPromoEndDate()
  {
    if ($this->hasField('field_promo_end_date') && $this->get('field_promo_end_date')->getString()) {
      return $this->get('field_promo_end_date')->getString();
    }
    return null;
  }

}

