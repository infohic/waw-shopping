<?php

namespace Drupal\commerce_product_feeds\Event;

use Drupal\Component\EventDispatcher\Event;
use Drupal\Core\Entity\EntityInterface;

/**
 * Event to generate feed id for a given entity.
 */
class EntityIdEvent extends Event {

  /**
   * The entity.
   *
   * @var \Drupal\Core\Entity\EntityInterface
   */
  protected $entity;

  /**
   * The serializer options context.
   *
   * @var array
   */
  protected $context;

  /**
   * The entity id in the feed.
   *
   * @var string
   */
  protected $id;

  /**
   * Builds the entity id event.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity.
   * @param array $context
   *   The serializer options context.
   */
  public function __construct(EntityInterface $entity, array $context) {
    $this->entity = $entity;
    $this->context = $context;
    $this->id = $entity->toUrl()->setAbsolute()->toString(TRUE)
      ->getGeneratedUrl();
  }

  /**
   * Gets the entity to generate the id for in the feed.
   *
   * @return \Drupal\Core\Entity\EntityInterface
   *   The entity.
   */
  public function getEntity() : EntityInterface {
    return $this->entity;
  }

  /**
   * Gets the array of serializer options.
   *
   * @return array
   *   Returns the array of options.
   */
  public function getContext() : array {
    return $this->context;
  }

  /**
   * Gets the entity id for the feed.
   *
   * @return string
   *   Returns the entity id for the feed.
   */
  public function getId() : string {
    return $this->id;
  }

  /**
   * Sets the entity feed id.
   *
   * @param string $id
   *   The id.
   */
  public function setId(string $id) {
    $this->id = $id;
  }

}
