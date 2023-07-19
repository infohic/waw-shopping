<?php

namespace Drupal\mdm_rest\Helpers;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_price\Price;
use Drupal\commerce_shipping\Entity\Shipment;
use Drupal\commerce_shipping\ProposedShipment;
use Drupal\commerce_shipping\ShipmentItem;
use Drupal\commerce_shipping\ShippingOrderManager;
use Drupal\Console\Bootstrap\Drupal;
use Drupal\Core\Field\EntityReferenceFieldItemList;
use Drupal\Core\Field\Plugin\Field\FieldType\EntityReferenceItem;
use Drupal\physical\Weight;
use Drupal\physical\WeightUnit;
use Drupal\profile\Entity\Profile;

class OrderHelper
{

  public static function setShippingAddress(Order $order, $addressData): void
  {
    $proposedShipment = OrderHelper::getProposedShipment($order, $addressData);

    $shipment = Shipment::create([
      'type' => 'default',
      'state' => 'draft',
    ]);
    $shipment->populateFromProposedShipment($proposedShipment);
    $shipment->save();
    $order->get('shipments')->appendItem($shipment);
    $order->save();


    $shippingProfile = $shipment->getShippingProfile();
    $shippingProfile->set('address', $addressData)->save();
    $order->save();
  }

  protected static function getProposedShipment(Order $order, $address): ProposedShipment
  {
    $proposedShipmentItems = [];
    /** @var OrderItem $item */
    foreach ($order->getItems() as $item) {
      $variation = $item->getPurchasedEntity();
      if ($variation->get('weight')->isEmpty()) {
        $weight = new Weight(1, WeightUnit::GRAM);
      }
      else {
        $weightItem = $variation->get('weight')->first();
        $weight = $weightItem->toMeasurement();
      }

      $proposedShipmentItems[] = new ShipmentItem([
        'order_item_id' => $item->id(),
        'title' => $item->getTitle(),
        'quantity' => $item->getQuantity(),
        'weight' => $weight,
        'declared_value' => $item->getTotalPrice()
      ]);
    }

    if ($order->hasField('shipments')) {
      $shipments = $order->get('shipments')->entity;
    }
    if ($shipments != null) {
      $shippingProfile = $shipments->getShippingProfile();
    } else {
      $shippingProfile = null;
    }

    if (!$shippingProfile) {
      $profile = Profile::create([
        'type' => 'customer',
        'address' => $address,
      ]);
      $profile->save();
    } else {
      $profile = Profile::load($shippingProfile->id());

      $profile->set('address', $address);
      $profile->save();
    }

    return new ProposedShipment([
      'type' => 'default',
      'order_id' => $order->id(),
      'package_type' => 'custom_box',
      'items' => $proposedShipmentItems,
      'shipping_profile' => $profile,
      'title' => "#" . $order->id() . "Shipment",
    ]);
  }

  public static function prepareOrderForPaymentProcess($order, $shippingAddress = ["country_code" => "MY"]){
    /** @var \Drupal\profile\Entity\ProfileInterface $shipping_profile */
    $shipping_profile = Profile::create([
      'type' => 'customer',
      'address' => $shippingAddress
    ]);
    $shipping_profile->save();

    /** @var ShippingOrderManager $shipping_order_manager */
    $shipping_order_manager = \Drupal::service('commerce_shipping.order_manager');
    $shipments = $shipping_order_manager->pack($order, $shipping_profile);
    $shipment = reset($shipments);
    $order->set('shipments',[$shipment]);
    /** @var EntityReferenceFieldItemList $firstShipment */
    $firstShipment = $order->shipments->first();
    $firstShipment->entity->save();
    $order->set('shipments', [$firstShipment->entity])->save();

    return $shipment;
  }
}
