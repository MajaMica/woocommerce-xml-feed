<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

final class DimensionParser
{
    public function parse(string $description): array|false
    {
        $description = trim($description);

        $patterns = [
            '/Š\s*:?\s*(\d+)[^\d]+D\s*:?\s*(\d+)[^\d]+V\s*:?\s*(\d+)/iu',
            '/(\d+)\s*[xX]\s*(\d+)\s*[xX]\s*(\d+)/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $description, $matches) === 1) {
                return [
                    'width' => (float) $matches[1],
                    'length' => (float) $matches[2],
                    'height' => (float) $matches[3],
                ];
            }
        }

        return false;
    }
}
