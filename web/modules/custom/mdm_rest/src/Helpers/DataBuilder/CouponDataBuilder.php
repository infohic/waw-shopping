<?php

namespace Drupal\mdm_rest\Helpers\DataBuilder;


use Drupal\commerce_promotion\Entity\Coupon;
use Drupal\commerce_promotion\Entity\Promotion;
use Drupal\mdm_rest\Helpers\DataBuilder\Abstraction\DataBuilder;

class CouponDataBuilder extends DataBuilder {

  public function __construct(Coupon $coupon)
  {
    parent::__construct();

    $promotion = Promotion::load($coupon->getPromotionId());

    $this->data = [
      'id' => $coupon->id(),
      'status' => $coupon->status->value,
      'code' => $coupon->getCode(),
      'startDate' => $coupon->getStartDate(),
      'endDate' => $coupon->getEndDate(),
      'usageLimit' => $coupon->getUsageLimit(),
      'usageLimitCustomer' => $coupon->getCustomerUsageLimit(),
      'promotion' => PromotionDataBuilder::create($promotion)->getData()
    ];
  }

}
