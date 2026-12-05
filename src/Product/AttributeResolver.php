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

    /** @return array{brand: string, color: string, size: string} */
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
                ? $this->normalizeValue($brands[0] ?? '')
                : '',
            'color' => $this->normalizeValue(
                $attributeReader($this->colorAttribute)
            ),
            'size' => $this->normalizeValue(
                $attributeReader($this->sizeAttribute)
            ),
        ];
    }

    private function normalizeValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
