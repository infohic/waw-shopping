<?php

namespace Drupal\mdm_rest\Entity;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\user\Entity\User;

class UserCustom extends User
{
  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type)
  {
    /** @var \Drupal\Core\Field\BaseFieldDefinition[] $fields */
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['facebook_social_id'] = BaseFieldDefinition::create('text_long')
      ->setLabel(t('Facebook social id'))
      ->setTranslatable(TRUE)
      ->setDescription(t('Facebook social id.'));

    $fields['instagram_social_id'] = BaseFieldDefinition::create('text_long')
      ->setLabel(t('Instagram social id'))
      ->setTranslatable(TRUE)
      ->setDescription(t('Instagram social id.'));

    $fields['google_social_id'] = BaseFieldDefinition::create('text_long')
      ->setLabel(t('Google social id'))
      ->setTranslatable(TRUE)
      ->setDescription(t('Google social id.'));

    $fields['tiktok_social_id'] = BaseFieldDefinition::create('text_long')
      ->setLabel(t('Tiktok social id'))
      ->setTranslatable(TRUE)
      ->setDescription(t('Tiktok social id.'));

    $fields['linkedin_social_id'] = BaseFieldDefinition::create('text_long')
      ->setLabel(t('Linkedin social id'))
      ->setTranslatable(TRUE)
      ->setDescription(t('LinkedIn social id.'));

    $fields['apple_social_id'] = BaseFieldDefinition::create('text_long')
      ->setLabel(t('Apple social id'))
      ->setTranslatable(TRUE)
      ->setDescription(t('Apple social id.'));

    return $fields;
  }
}

