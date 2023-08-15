<?php

namespace Drupal\mdm_device\Entity;

use Drupal\Core\Entity\EditorialContentEntityBase;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\ContentEntityInterface;

/**
 * Defines the device entity.
 *
 * @ingroup device
 *
 * @ContentEntityType(
 *   id = "device",
 *   label = @Translation("Device"),
 *   handlers = {
 *     "view_builder" = "Drupal\Core\Entity\EntityViewBuilder",
 *     "list_builder" = "Drupal\Core\Entity\EntityListBuilder",
 *     "views_data" = "Drupal\views\EntityViewsData",
 *     "access" = "Drupal\Core\Entity\EntityAccessControlHandler",
 *   },
 *   base_table = "device",
 *   entity_keys = {
 *     "id" = "id",
 *     "fingerprint" = "fingerprint",
 *     "firebaseToken" = "firebaseToken",
 *     "pushStatus" = "pushStatus"
 *   },
 * )
 */

class Device extends EditorialContentEntityBase implements ContentEntityInterface {

  public function setPushStatus($pushStatus){
    $this->set('pushStatus', $pushStatus);
    return $this;
  }

  public function setFirebaseToken($firebaseToken){
    $this->set('firebaseToken', $firebaseToken);
    return $this;
  }

  public function setOperatingSystem($operatingSystem){
    $this->set('operatingSystem', $operatingSystem);
    return $this;
  }

  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {

    // Standard field, used as unique if primary index.
    $fields['id'] = BaseFieldDefinition::create('integer')
      ->setLabel(t('ID'))
      ->setDescription(t('The ID of the Device entity.'))
      ->setReadOnly(TRUE);

    $fields['userId'] = BaseFieldDefinition::create('integer')
      ->setLabel(t('ID'))
      ->setDescription(t('The ID of User entity.'))
      ->setReadOnly(TRUE);

    // Standard field, used as unique if primary index.
    $fields['fingerprint'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Fingerprint'))
      ->setDescription(t('The fingerprint of device.'));

    // Standard field, used as unique if primary index.
    $fields['firebaseToken'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Firebase token'))
      ->setDefaultValue(TRUE)
      ->setDescription(t('Firebase token.'));

    // Standard field, used as unique if primary index.
    $fields['pushStatus'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Push status'))
      ->setDefaultValue(true)
      ->setDescription(t('Push status of device.'));

    $fields['operatingSystem'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Operating System'))
      ->setDefaultValue(true)
      ->setDescription(t('Operating System.'));

    return $fields;
  }
}
