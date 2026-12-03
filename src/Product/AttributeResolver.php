<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

use Closure;

final class AttributeResolver
{
    public function __construct(
        private readonly Closure $termResolver,
        private readonly string $brandAttribute = 'pa_brand',
        private readonly string $colorAttribute = 'pa_color',
        private readonly string $sizeAttribute = 'pa_size'
    ) {
    }

    public function resolve(
        int $productId,
        Closure $attributeReader
    ): array {
        $brands = ($this->termResolver)(
            $productId,
            $this->brandAttribute
        );

        return [
            'brand' => is_array($brands)
                ? (string) ($brands[0] ?? '')
                : '',
            'color' => (string) $attributeReader($this->colorAttribute),
            'size' => (string) $attributeReader($this->sizeAttribute),
        ];
    }
}
