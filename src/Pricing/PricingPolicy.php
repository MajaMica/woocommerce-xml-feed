<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Pricing;

use InvalidArgumentException;

final readonly class PricingPolicy
{
    public function __construct(
        public float $saleMultiplier = 1.0
    ) {
        if (!is_finite($saleMultiplier) || $saleMultiplier <= 0) {
            throw new InvalidArgumentException(
                'Sale multiplier must be finite and greater than zero.'
            );
        }
    }

    public static function legacy(): self
    {
        return new self(1.12);
    }
}
