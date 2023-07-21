<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder\Order;


use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\commerce_promotion\Entity\Promotion;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class CouponDataBuilder extends DataBuilder {

  public function __construct(Coupon $coupon)
  {
    parent::__construct();

    $promotion = Promotion::load($coupon->getPromotionId());

    if($coupon->getEndDate()) {
      $endDate = $coupon->getEndDate()->format('Y-m-d H:i:s');
    }
    if($coupon->getStartDate()){
      $startDate = $coupon->getStartDate()->format('Y-m-d H:i:s');
    }

    $this->data = [
      'id' => $coupon->id(),
      'status' => $coupon->status->value,
      'code' => $coupon->getCode(),
      'startDate' => $startDate ?? null,
      'endDate' => $endDate ?? null,
      'usageLimit' => $coupon->getUsageLimit(),
      'usageLimitCustomer' => $coupon->getCustomerUsageLimit(),
      'promotion' => PromotionDataBuilder::create($promotion)->getData()
    ];
  }

}
