<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final class StockResolver
{
    public function __construct(
        private readonly StockPolicy $policy = new StockPolicy()
    ) {
    }

    public function resolve(
        bool $manageStock,
        int|float|string|null $quantity,
        string $stockStatus,
        bool $backordersAllowed = false
    ): int {
        if ($this->policy->mode === StockMode::Fixed) {
            return $this->policy->fixedQuantity;
        }

        if ($stockStatus === 'outofstock') {
            return 0;
        }

        if ($stockStatus === 'onbackorder') {
            return $backordersAllowed
                ? $this->policy->backorderQuantity
                : 0;
        }

        if ($stockStatus !== 'instock') {
            return 0;
        }

        if (!$manageStock) {
            return $this->policy->mode === StockMode::Hybrid
                ? $this->policy->unmanagedQuantity
                : 0;
        }

        if ($quantity === null) {
            return 0;
        }

        $value = (string) $quantity;

        if (!preg_match('/^-?\d+(?:\.\d+)?$/D', $value)) {
            throw new InvalidArgumentException(
                'Invalid stock quantity.'
            );
        }

        $stock = BigDecimal::of($value);

        if (!$stock->isGreaterThan('0')) {
            return $backordersAllowed
                ? $this->policy->backorderQuantity
                : 0;
        }

        return $stock
            ->toScale(0, RoundingMode::Down)
            ->toInt();
    }
}
