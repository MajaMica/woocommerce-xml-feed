<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Pricing;

final class PricingEngine
{
    private const SALE_MULTIPLIER = 1.12;

    public function calculate(
        float $regularPrice,
        float $salePrice,
        ?float $overridePrice = null
    ): float {
        if ($overridePrice !== null && $overridePrice > 0) {
            return $overridePrice;
        }

        if ($salePrice > 0) {
            return round($salePrice * self::SALE_MULTIPLIER, 2);
        }

        return $regularPrice;
    }
}
