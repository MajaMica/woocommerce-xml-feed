<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Pricing;

final class PricingEngine
{
    public function __construct(
        private readonly PricingPolicy $policy = new PricingPolicy()
    ) {
    }

    public function calculate(
        float $regularPrice,
        float $salePrice,
        ?float $overridePrice = null
    ): float {
        if ($overridePrice !== null && $overridePrice > 0) {
            return $overridePrice;
        }

        if ($salePrice > 0) {
            return round(
                $salePrice * $this->policy->saleMultiplier,
                2
            );
        }

        return $regularPrice;
    }
}
