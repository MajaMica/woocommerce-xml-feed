<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

final readonly class ProductSnapshot
{
    /**
     * @param list<int> $galleryImageIds
     * @param array<string, string> $attributes
     * @param list<array{id: int, name: string, parent: int}> $categories
     */
    public function __construct(
        public int $id,
        public string $sku,
        public string $name,
        public string $description = '',
        public string $shortDescription = '',
        public string $ean = '',
        public int $featuredImageId = 0,
        public array $galleryImageIds = [],
        public array $attributes = [],
        public array $categories = [],
        public string $regularPrice = '',
        public string $salePrice = '',
        public string $taxClass = '',
        public string $width = '',
        public string $length = '',
        public string $height = '',
        public string $weight = '',
        public bool $manageStock = false,
        public int|float|string|null $stockQuantity = null,
        public string $stockStatus = 'instock',
        public bool $backordersAllowed = false
    ) {
    }
}
