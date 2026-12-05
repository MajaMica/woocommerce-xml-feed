<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

final readonly class ProductData
{
    /** @param list<string> $images */
    public function __construct(
        public int $id,
        public string $ean,
        public string $sku,
        public string $name,
        public string $description,
        public array $images,
        public string $brand,
        public string $categoryPath,
        public string $purchasePrice,
        public string $salePrice,
        public string $taxClass,
        public string $width,
        public string $length,
        public string $height,
        public string $weight,
        public string $color,
        public string $size,
        public int $groupId,
        public int $stock
    ) {
    }
}
