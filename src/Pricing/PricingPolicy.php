<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Pricing;

use Brick\Math\BigDecimal;
use InvalidArgumentException;

final readonly class PricingPolicy
{
    public BigDecimal $saleMultiplier;

    public function __construct(string $saleMultiplier = '1.00')
    {
        if (!preg_match('/^\d+(?:\.\d+)?$/D', $saleMultiplier)) {
            throw new InvalidArgumentException(
                'Sale multiplier must be a valid positive decimal.'
            );
        }

        $multiplier = BigDecimal::of($saleMultiplier);

        if ($multiplier->isLessThanOrEqualTo('0')) {
            throw new InvalidArgumentException(
                'Sale multiplier must be greater than zero.'
            );
        }

        $this->saleMultiplier = $multiplier;
    }

    public static function legacy(): self
    {
        return new self('1.12');
    }
}
