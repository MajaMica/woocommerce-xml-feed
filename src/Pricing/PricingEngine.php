<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Pricing;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class PricingEngine
{
    public function __construct(
        private readonly PricingPolicy $policy = new PricingPolicy()
    ) {
    }

    public function calculate(
        string $regularPrice,
        string $salePrice,
        ?string $overridePrice = null
    ): string {
        if ($overridePrice !== null && $overridePrice !== '') {
            $override = BigDecimal::of($overridePrice);

            if ($override->isGreaterThan('0')) {
                return $this->normalize($override);
            }
        }

        $sale = BigDecimal::of($salePrice === '' ? '0' : $salePrice);

        if ($sale->isGreaterThan('0')) {
            return $this->normalize(
                $sale
                    ->multipliedBy($this->policy->saleMultiplier)
                    ->toScale(2, RoundingMode::HalfUp)
            );
        }

        return $this->normalize(
            BigDecimal::of($regularPrice === '' ? '0' : $regularPrice)
        );
    }

    private function normalize(BigDecimal $amount): string
    {
        $value = (string) $amount;

        return str_contains($value, '.')
            ? rtrim(rtrim($value, '0'), '.')
            : $value;
    }
}
