<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

use InvalidArgumentException;

final readonly class StockPolicy
{
    public function __construct(
        public StockMode $mode = StockMode::Fixed,
        public int $fixedQuantity = 100,
        public int $unmanagedQuantity = 100,
        public int $backorderQuantity = 0
    ) {
        if (
            $fixedQuantity < 0 ||
            $unmanagedQuantity < 0 ||
            $backorderQuantity < 0
        ) {
            throw new InvalidArgumentException(
                'Stock policy quantities must be non-negative.'
            );
        }
    }

    public static function legacy(): self
    {
        return new self(StockMode::Fixed, 100);
    }
}
