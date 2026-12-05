<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Pricing;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final class DecimalFormatter
{
    public function format(
        string $amount,
        int $scale = 2,
        string $decimalSeparator = ',',
        string $thousandsSeparator = '.'
    ): string {
        if ($scale < 0) {
            throw new InvalidArgumentException(
                'Decimal scale must not be negative.'
            );
        }

        $value = (string) BigDecimal::of($amount)
            ->toScale($scale, RoundingMode::HalfUp);

        $negative = str_starts_with($value, '-');

        if ($negative) {
            $value = substr($value, 1);
        }

        $parts = explode('.', $value, 2);

        $integer = implode(
            $thousandsSeparator,
            array_map(
                'strrev',
                array_reverse(str_split(strrev($parts[0]), 3))
            )
        );

        return ($negative ? '-' : '')
            . $integer
            . (isset($parts[1])
                ? $decimalSeparator . $parts[1]
                : '');
    }
}
